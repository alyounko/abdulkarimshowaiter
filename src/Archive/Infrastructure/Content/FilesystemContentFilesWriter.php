<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Content;

use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\Port\ContentFilesWriter;
use Symfony\Component\Yaml\Yaml;

final readonly class FilesystemContentFilesWriter implements ContentFilesWriter
{
    private const CURATED_CATALOG_FILES = [
        'artworks.yaml',
        'ai-portraits.yaml',
        'interviews.yaml',
    ];

    public function __construct(
        private string $curatedContentDirectory,
        private LegacyPublicationExtractor $publicationExtractor = new LegacyPublicationExtractor,
    ) {}

    public function writeArchiveFiles(
        string $outputDirectory,
        array $articles,
        array $editorialEssays,
        array $poetryLetters,
        string $privacyPolicyBodyHtml,
        array $publications,
    ): void {
        $baseDir = rtrim($outputDirectory, '/\\');
        $this->ensureDirectory($baseDir);

        $this->writeProfileYaml($baseDir.DIRECTORY_SEPARATOR.'profile.yaml', $privacyPolicyBodyHtml);
        $this->writeFile(
            $baseDir.DIRECTORY_SEPARATOR.'publications.yaml',
            $this->publicationExtractor->toYaml($publications),
        );
        $this->ensureCuratedCatalogFiles($baseDir);

        $articlesDir = $baseDir.DIRECTORY_SEPARATOR.'articles';
        $this->resetProseDirectory($articlesDir);
        foreach ($articles as $article) {
            $fileName = sprintf('%02d-%s.html', $article->sortOrder, $article->slug->value);
            $frontmatter = [
                'slug' => $article->slug->value,
                'title' => $article->title,
                'sort_order' => $article->sortOrder,
                'published_at' => $article->publishedAt?->format('Y-m-d H:i:s'),
                'author_signature' => $article->authorSignature,
                'legacy_slugs' => $article->legacySlugs,
            ];

            $this->writeFrontmatterFile(
                $articlesDir.DIRECTORY_SEPARATOR.$fileName,
                $frontmatter,
                $article->bodyHtml,
            );
        }

        $essaysDir = $baseDir.DIRECTORY_SEPARATOR.'essays';
        $this->resetProseDirectory($essaysDir);
        foreach ($editorialEssays as $essay) {
            $fileName = sprintf('%s.md', $essay->slug->value);
            $frontmatter = [
                'slug' => $essay->slug->value,
                'title' => $essay->title,
                'contextual_hub' => $essay->contextualHub->value,
                'published_at' => $essay->publishedAt?->format('Y-m-d H:i:s'),
                'legacy_slugs' => $essay->legacySlugs,
            ];

            $this->writeFrontmatterFile(
                $essaysDir.DIRECTORY_SEPARATOR.$fileName,
                $frontmatter,
                $essay->bodyHtml,
            );
        }

        $poemsDir = $baseDir.DIRECTORY_SEPARATOR.'poems';
        $this->resetProseDirectory($poemsDir);
        foreach ($poetryLetters as $letter) {
            $fileName = sprintf('%02d-%s.html', $letter->sortOrder, $letter->slug->value);
            $frontmatter = [
                'slug' => $letter->slug->value,
                'letter_name' => $letter->letterName,
                'title' => $letter->title,
                'sort_order' => $letter->sortOrder,
                'legacy_slugs' => $letter->legacySlugs,
            ];

            $this->writeFrontmatterFile(
                $poemsDir.DIRECTORY_SEPARATOR.$fileName,
                $frontmatter,
                $letter->bodyHtml,
            );
        }
    }

    private function writeProfileYaml(string $targetPath, string $privacyPolicyBodyHtml): void
    {
        $templatePath = rtrim($this->curatedContentDirectory, '/\\').DIRECTORY_SEPARATOR.'profile.yaml';
        $sourcePath = is_file($targetPath) ? $targetPath : $templatePath;

        if (! is_file($sourcePath)) {
            throw new ContentSourceException(sprintf('Profile YAML template not found: %s', $sourcePath));
        }

        $parsed = Yaml::parseFile($sourcePath);
        if (! is_array($parsed) || ! isset($parsed['privacy_policy']) || ! is_array($parsed['privacy_policy'])) {
            throw new ContentSourceException(sprintf('Invalid profile.yaml structure in %s.', $sourcePath));
        }

        $formattedHtml = str_replace('</p><p', "</p>\n<p", trim($privacyPolicyBodyHtml));
        $parsed['privacy_policy']['body_html'] = $formattedHtml."\n";

        $dumped = Yaml::dump($parsed, 4, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);
        $this->writeFile($targetPath, $dumped);
    }

    private function ensureCuratedCatalogFiles(string $outputDirectory): void
    {
        $sourceBase = rtrim($this->curatedContentDirectory, '/\\');

        foreach (self::CURATED_CATALOG_FILES as $filename) {
            $sourcePath = $sourceBase.DIRECTORY_SEPARATOR.$filename;
            $targetPath = $outputDirectory.DIRECTORY_SEPARATOR.$filename;

            if (is_file($targetPath) || ! is_file($sourcePath)) {
                continue;
            }

            $contents = file_get_contents($sourcePath);
            if ($contents === false) {
                throw new ContentSourceException(sprintf('Unable to read curated content file: %s', $sourcePath));
            }

            $this->writeFile($targetPath, $contents);
        }
    }

    /**
     * @param  array<string, mixed>  $frontmatter
     */
    private function writeFrontmatterFile(string $path, array $frontmatter, string $bodyHtml): void
    {
        $yaml = rtrim(Yaml::dump($frontmatter, 2, 2));
        $content = "---\n".$yaml."\n---\n".$bodyHtml."\n";
        $this->writeFile($path, $content);
    }

    private function resetProseDirectory(string $directory): void
    {
        $this->ensureDirectory($directory);

        $entries = scandir($directory);
        if ($entries === false) {
            return;
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if ($ext !== 'html' && $ext !== 'md') {
                continue;
            }
            $fullPath = $directory.DIRECTORY_SEPARATOR.$entry;
            if (is_file($fullPath)) {
                unlink($fullPath);
            }
        }
    }

    private function ensureDirectory(string $directory): void
    {
        if (is_dir($directory)) {
            return;
        }

        if (! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new ContentSourceException(sprintf('Unable to create directory: %s', $directory));
        }
    }

    private function writeFile(string $path, string $content): void
    {
        if (file_put_contents($path, $content) === false) {
            throw new ContentSourceException(sprintf('Unable to write file: %s', $path));
        }
    }
}
