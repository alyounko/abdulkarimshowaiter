<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Content;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use PDO;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Domain\Publication\CoverImage;
use Src\Archive\Domain\Publication\Publication;
use Src\Archive\Domain\Publication\PublicationType;
use Symfony\Component\Yaml\Yaml;

final readonly class LegacyPublicationExtractor
{
    private const BOOKS_POST_ID = 186;

    private const DIWANS_POST_ID = 172;

    /**
     * Canonical semantic ASCII slugs keyed by legacy relative PDF path.
     *
     * @var array<string, string>
     */
    private const LEGACY_PDF_TO_SLUG = [
        '2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf' => 'mahrajan-al-huruf',
        '2025/02/d982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf' => 'shir-al-hallaj-wa-falsafatuhu',
        '2025/02/d8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf' => 'al-arad-wa-al-alamat-al-tibbiyah',
        '2025/02/d987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf' => 'hilal-al-ghurbah',
        '2025/02/d8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf' => 'rahil-fi-abad-al-abjadiyah',
        '2025/02/d8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf' => 'dairat-al-milh',
        '2025/02/d8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf' => 'atbaq-shiriyah',
        '2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf' => 'hiwariyah-shiriyah',
    ];

    /**
     * @return list<Publication>
     */
    public function extractFromLegacySqlite(
        string $sqlitePath,
        ?string $legacyMediaRoot = null,
        ?string $curatedPublicationsDirectory = null,
    ): array {
        if (! is_file($sqlitePath)) {
            throw new ContentSourceException(sprintf('Legacy SQLite database not found: %s', $sqlitePath));
        }

        $pdo = new PDO('sqlite:'.$sqlitePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $booksHtml = $this->fetchHubHtml($pdo, self::BOOKS_POST_ID);
        $diwansHtml = $this->fetchHubHtml($pdo, self::DIWANS_POST_ID);

        return array_merge(
            $this->extractFromHubHtml($booksHtml, PublicationType::Book, $legacyMediaRoot, $curatedPublicationsDirectory),
            $this->extractFromHubHtml($diwansHtml, PublicationType::Diwan, $legacyMediaRoot, $curatedPublicationsDirectory),
        );
    }

    /**
     * @param  list<Publication>  $publications
     */
    public function toYaml(array $publications): string
    {
        $items = array_map(
            static fn (Publication $publication): array => [
                'slug' => $publication->slug,
                'type' => $publication->type->value,
                'title' => $publication->title,
                'cover' => [
                    'path' => $publication->cover->fallbackPath,
                    'webp' => $publication->cover->webpPath,
                    'width' => $publication->cover->width,
                    'height' => $publication->cover->height,
                ],
                'pdf_path' => $publication->pdfPath,
                'pdf_size_bytes' => $publication->pdfSizeBytes,
                'legacy_pdf_path' => $publication->legacyPdfPath,
                'sort_order' => $publication->sortOrder,
            ],
            $publications,
        );

        return Yaml::dump(['publications' => $items], 4, 2);
    }

    private function fetchHubHtml(PDO $pdo, int $postId): string
    {
        $statement = $pdo->prepare('SELECT content FROM content WHERE post_id = :post_id LIMIT 1');
        $statement->execute(['post_id' => $postId]);
        $content = $statement->fetchColumn();

        if (! is_string($content) || trim($content) === '') {
            throw new ContentSourceException(sprintf('Legacy hub row post_id=%d was not found or has empty content.', $postId));
        }

        return $content;
    }

    /**
     * @return list<Publication>
     */
    private function extractFromHubHtml(
        string $rawHtml,
        PublicationType $type,
        ?string $legacyMediaRoot,
        ?string $curatedPublicationsDirectory,
    ): array {
        $withoutComments = preg_replace('/<!--.*?-->/s', '', $rawHtml) ?? $rawHtml;

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousLibxmlErrors = libxml_use_internal_errors(true);

        try {
            $document->loadHTML(
                '<?xml encoding="UTF-8"><div>'.$withoutComments.'</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING,
            );
            libxml_clear_errors();
        } finally {
            libxml_use_internal_errors($previousLibxmlErrors);
        }

        $xpath = new DOMXPath($document);
        $columns = $xpath->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " wp-block-column ") and not(contains(concat(" ", normalize-space(@class), " "), " wp-block-columns "))]',
        );

        if ($columns === false) {
            throw new ContentSourceException('Failed to query legacy publication columns.');
        }

        $publications = [];
        $sortOrder = 1;

        foreach ($columns as $column) {
            if (! $column instanceof DOMNode) {
                continue;
            }

            $rawTitle = $this->extractTitle($xpath, $column);
            $rawCoverUrl = $this->extractCoverUrl($xpath, $column);
            $rawPdfUrl = $this->extractPdfUrl($xpath, $column);

            if ($rawTitle === null || $rawPdfUrl === null || $rawCoverUrl === null) {
                continue;
            }

            $title = $this->normalizeTitle($rawTitle);
            $legacyPdfPath = $this->normalizeLegacyRelativePath($rawPdfUrl);
            $legacyCoverPath = $this->normalizeLegacyRelativePath($rawCoverUrl);
            $slug = $this->resolveSlug($legacyPdfPath);

            $coverExtension = strtolower(pathinfo($legacyCoverPath, PATHINFO_EXTENSION));
            if ($coverExtension === '') {
                throw new ContentSourceException(sprintf('Could not determine file extension for cover "%s".', $legacyCoverPath));
            }

            [$width, $height] = $this->measureImageDimensions(
                $legacyMediaRoot,
                $legacyCoverPath,
                $curatedPublicationsDirectory,
                sprintf('%s-cover.%s', $slug, $coverExtension),
            );
            $pdfSizeBytes = $this->measureFileSize(
                $legacyMediaRoot,
                $legacyPdfPath,
                $curatedPublicationsDirectory,
                sprintf('%s.pdf', $slug),
            );

            $publications[] = new Publication(
                slug: $slug,
                type: $type,
                title: $title,
                cover: new CoverImage(
                    fallbackPath: sprintf('/media/publications/%s-cover.%s', $slug, $coverExtension),
                    webpPath: sprintf('/media/publications/%s-cover.webp', $slug),
                    width: $width,
                    height: $height,
                ),
                pdfPath: sprintf('/media/publications/%s.pdf', $slug),
                pdfSizeBytes: $pdfSizeBytes,
                legacyPdfPath: $legacyPdfPath,
                sortOrder: $sortOrder,
            );

            $sortOrder++;
        }

        return $publications;
    }

    private function extractTitle(DOMXPath $xpath, DOMNode $column): ?string
    {
        $headings = $xpath->query('.//*[contains(@class, "is-service-name")]', $column);
        if ($headings !== false && $headings->length > 0) {
            $node = $headings->item(0);
            if ($node instanceof DOMNode && trim($node->textContent) !== '') {
                return $node->textContent;
            }
        }

        $strongs = $xpath->query('.//p[contains(@class, "has-text-align-center")]/strong', $column);
        if ($strongs !== false && $strongs->length > 0) {
            $node = $strongs->item(0);
            if ($node instanceof DOMNode && trim($node->textContent) !== '') {
                return $node->textContent;
            }
        }

        return null;
    }

    private function extractCoverUrl(DOMXPath $xpath, DOMNode $column): ?string
    {
        $images = $xpath->query('.//*[contains(@class, "wp-block-image")]//img', $column);
        if ($images === false || $images->length === 0) {
            return null;
        }

        $image = $images->item(0);
        if (! $image instanceof DOMElement) {
            return null;
        }

        $src = trim($image->getAttribute('src'));

        return $src !== '' ? $src : null;
    }

    private function extractPdfUrl(DOMXPath $xpath, DOMNode $column): ?string
    {
        $links = $xpath->query('.//*[contains(@class, "wp-block-file")]//a[contains(@href, ".pdf")]', $column);
        if ($links === false || $links->length === 0) {
            return null;
        }

        $link = $links->item(0);
        if (! $link instanceof DOMElement) {
            return null;
        }

        $href = trim($link->getAttribute('href'));

        return $href !== '' ? $href : null;
    }

    private function normalizeTitle(string $rawTitle): string
    {
        return preg_replace('/\s+/u', ' ', trim($rawTitle)) ?? trim($rawTitle);
    }

    private function normalizeLegacyRelativePath(string $urlOrPath): string
    {
        $withoutQuery = explode('?', trim($urlOrPath), 2)[0];
        $withoutFragment = explode('#', $withoutQuery, 2)[0];

        if (preg_match('#wp-content/uploads/(\d{4}/\d{2}/[^"\s?]+)$#', $withoutFragment, $matches) === 1) {
            return $matches[1];
        }

        return ltrim($withoutFragment, '/');
    }

    private function resolveSlug(string $legacyPdfPath): string
    {
        if (! isset(self::LEGACY_PDF_TO_SLUG[$legacyPdfPath])) {
            throw new ContentSourceException(sprintf('Unmapped legacy publication PDF path: %s', $legacyPdfPath));
        }

        return self::LEGACY_PDF_TO_SLUG[$legacyPdfPath];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function measureImageDimensions(
        ?string $legacyMediaRoot,
        string $relativePath,
        ?string $curatedPublicationsDirectory,
        string $curatedFilename,
    ): array {
        $fullPath = $this->resolveExistingAssetPath(
            $legacyMediaRoot,
            $relativePath,
            $curatedPublicationsDirectory,
            $curatedFilename,
            'Legacy cover image',
        );

        $size = getimagesize($fullPath);
        if (! is_array($size) || $size[0] <= 0 || $size[1] <= 0) {
            throw new ContentSourceException(sprintf('Unable to measure dimensions for cover image: %s', $fullPath));
        }

        return [(int) $size[0], (int) $size[1]];
    }

    private function measureFileSize(
        ?string $legacyMediaRoot,
        string $relativePath,
        ?string $curatedPublicationsDirectory,
        string $curatedFilename,
    ): int {
        $fullPath = $this->resolveExistingAssetPath(
            $legacyMediaRoot,
            $relativePath,
            $curatedPublicationsDirectory,
            $curatedFilename,
            'Legacy PDF',
        );

        $bytes = filesize($fullPath);
        if ($bytes === false || $bytes <= 0) {
            throw new ContentSourceException(sprintf('Unable to measure byte size for PDF: %s', $fullPath));
        }

        return $bytes;
    }

    private function resolveExistingAssetPath(
        ?string $legacyMediaRoot,
        string $relativePath,
        ?string $curatedPublicationsDirectory,
        string $curatedFilename,
        string $label,
    ): string {
        $primaryPath = null;
        if ($legacyMediaRoot !== null && trim($legacyMediaRoot) !== '') {
            $primaryPath = rtrim($legacyMediaRoot, '/\\').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            if (is_file($primaryPath)) {
                return $primaryPath;
            }
        }

        if ($curatedPublicationsDirectory !== null && trim($curatedPublicationsDirectory) !== '') {
            $fallbackPath = rtrim($curatedPublicationsDirectory, '/\\').DIRECTORY_SEPARATOR.$curatedFilename;
            if (is_file($fallbackPath)) {
                return $fallbackPath;
            }
        }

        throw new ContentSourceException(sprintf('%s file not found: %s', $label, $primaryPath ?? $relativePath));
    }
}
