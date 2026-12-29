<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Content;

use DateTimeImmutable;
use InvalidArgumentException;
use Src\Archive\Application\ArchiveContentBundle;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\Port\ContentSourceReader;
use Src\Archive\Domain\Article\Article;
use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\AuthorProfile\CareerStat;
use Src\Archive\Domain\AuthorProfile\CuratedQuote;
use Src\Archive\Domain\AuthorProfile\PortraitImage;
use Src\Archive\Domain\EditorialEssay\EditorialEssay;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\Interview\YouTubeVideoId;
use Src\Archive\Domain\Poetry\PoetryLetter;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;
use Src\Archive\Domain\Publication\CoverImage;
use Src\Archive\Domain\Publication\Publication;
use Src\Archive\Domain\Publication\PublicationType;
use Src\Archive\Domain\Text\ArabicTextNormalizer;
use Src\Archive\Domain\Text\ExcerptGenerator;
use Src\Archive\Domain\Text\HtmlPlainTextExtractor;
use Src\Archive\Domain\Text\ProseCleaningMode;
use Src\Archive\Domain\Text\WordPressHtmlCleaner;
use Src\Archive\Domain\ValueObject\ArchiveSlug;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;
use ValueError;

final readonly class YamlContentSourceReader implements ContentSourceReader
{
    private const PROFILE_FILENAME = 'profile.yaml';

    private const PUBLICATIONS_FILENAME = 'publications.yaml';

    private const ARTWORKS_FILENAME = 'artworks.yaml';

    private const AI_PORTRAITS_FILENAME = 'ai-portraits.yaml';

    private const INTERVIEWS_FILENAME = 'interviews.yaml';

    public function __construct(
        private FrontmatterParser $frontmatterParser = new FrontmatterParser,
        private WordPressHtmlCleaner $htmlCleaner = new WordPressHtmlCleaner,
    ) {}

    public function readArchiveContent(string $directory): ArchiveContentBundle
    {
        $baseDir = rtrim($directory, '/\\');
        $path = $baseDir.DIRECTORY_SEPARATOR.self::PROFILE_FILENAME;

        if (! is_file($path)) {
            throw new ContentSourceException(sprintf('Content file not found: %s', $path));
        }

        $parsed = $this->parseYamlMapping($path);

        try {
            $authorData = $this->requireArray($parsed, 'author_profile');
            $policyData = $this->requireArray($parsed, 'privacy_policy');

            return new ArchiveContentBundle(
                authorProfile: $this->buildAuthorProfile($authorData),
                privacyPolicy: $this->buildPrivacyPolicy($policyData),
                articles: $this->readArticlesDirectory($baseDir.DIRECTORY_SEPARATOR.'articles'),
                editorialEssays: $this->readEssaysDirectory($baseDir.DIRECTORY_SEPARATOR.'essays'),
                poetryLetters: $this->readPoemsDirectory($baseDir.DIRECTORY_SEPARATOR.'poems'),
            );
        } catch (InvalidArgumentException $exception) {
            throw new ContentSourceException(
                sprintf('Invalid archive content in %s: %s', $directory, $exception->getMessage()),
                previous: $exception,
            );
        }
    }

    public function readPublications(string $directory): ?array
    {
        $path = rtrim($directory, '/\\').DIRECTORY_SEPARATOR.self::PUBLICATIONS_FILENAME;

        if (! is_file($path)) {
            return null;
        }

        $parsed = $this->parseYamlMapping($path);

        try {
            $rawPublications = $this->requireArray($parsed, 'publications');
            $publications = [];
            $seenSlugs = [];

            foreach ($rawPublications as $index => $entry) {
                if (! is_array($entry)) {
                    throw new ContentSourceException(sprintf('publications[%s] must be a mapping.', (string) $index));
                }

                $publication = $this->buildPublication($entry);
                if (isset($seenSlugs[$publication->slug])) {
                    throw new ContentSourceException(sprintf('Duplicate publication slug "%s" in %s.', $publication->slug, $path));
                }
                $seenSlugs[$publication->slug] = true;
                $publications[] = $publication;
            }

            return $publications;
        } catch (InvalidArgumentException|ValueError $exception) {
            throw new ContentSourceException(
                sprintf('Invalid publications content in %s: %s', $path, $exception->getMessage()),
                previous: $exception,
            );
        }
    }

    /**
     * @return list<GalleryItem>|null
     */
    public function readGalleryItems(string $directory, GalleryCollection $collection): ?array
    {
        $filename = match ($collection) {
            GalleryCollection::Artwork => self::ARTWORKS_FILENAME,
            GalleryCollection::AiPortrait => self::AI_PORTRAITS_FILENAME,
        };

        $path = rtrim($directory, '/\\').DIRECTORY_SEPARATOR.$filename;

        if (! is_file($path)) {
            return null;
        }

        $parsed = $this->parseYamlMapping($path);
        $rawItems = $this->requireArray($parsed, 'items');

        $items = [];
        $seenSlugs = [];
        $seenSortOrders = [];

        try {
            foreach ($rawItems as $index => $entry) {
                if (! is_array($entry)) {
                    throw new ContentSourceException(sprintf('items[%s] in %s must be a mapping.', (string) $index, $path));
                }

                $item = new GalleryItem(
                    collection: $collection,
                    slug: $this->requireString($entry, 'slug'),
                    label: $this->requireString($entry, 'label'),
                    imagePath: $this->requireString($entry, 'image_path'),
                    webpPath: $this->requireString($entry, 'webp_path'),
                    sortOrder: $this->requireInt($entry, 'sort_order'),
                );

                if (isset($seenSlugs[$item->slug])) {
                    throw new ContentSourceException(sprintf('Duplicate gallery slug "%s" in %s.', $item->slug, $path));
                }

                if (isset($seenSortOrders[$item->sortOrder])) {
                    throw new ContentSourceException(sprintf('Duplicate gallery sort_order %d in %s.', $item->sortOrder, $path));
                }

                $seenSlugs[$item->slug] = true;
                $seenSortOrders[$item->sortOrder] = true;
                $items[] = $item;
            }
        } catch (InvalidArgumentException $exception) {
            throw new ContentSourceException(
                sprintf('Invalid gallery content in %s: %s', $path, $exception->getMessage()),
                previous: $exception,
            );
        }

        usort($items, static fn (GalleryItem $a, GalleryItem $b): int => $a->sortOrder <=> $b->sortOrder);

        return $items;
    }

    /**
     * @return list<Interview>|null
     */
    public function readInterviews(string $directory): ?array
    {
        $path = rtrim($directory, '/\\').DIRECTORY_SEPARATOR.self::INTERVIEWS_FILENAME;

        if (! is_file($path)) {
            return null;
        }

        $parsed = $this->parseYamlMapping($path);
        $rawInterviews = $this->requireArray($parsed, 'interviews');

        if ($rawInterviews === []) {
            throw new ContentSourceException(sprintf('Expected a non-empty list at key "interviews" in %s.', $path));
        }

        try {
            $interviews = [];
            $seenIds = [];
            $position = 0;

            foreach ($rawInterviews as $index => $entry) {
                if (! is_array($entry)) {
                    throw new ContentSourceException(sprintf('interviews[%s] must be a mapping.', (string) $index));
                }

                $position++;
                $youtubeId = new YouTubeVideoId($this->requireString($entry, 'youtube_id'));

                if (isset($seenIds[$youtubeId->value])) {
                    throw new ContentSourceException(sprintf(
                        'Duplicate YouTube video ID "%s" in %s.',
                        $youtubeId->value,
                        $path,
                    ));
                }
                $seenIds[$youtubeId->value] = true;

                $startSeconds = null;
                if (array_key_exists('start_seconds', $entry) && $entry['start_seconds'] !== null) {
                    if (! is_int($entry['start_seconds'])) {
                        throw new ContentSourceException(sprintf('interviews[%s].start_seconds must be an integer or null.', (string) $index));
                    }
                    $startSeconds = $entry['start_seconds'];
                }

                $sortOrder = array_key_exists('sort_order', $entry)
                    ? $this->requireInt($entry, 'sort_order')
                    : $position;

                $interviews[] = new Interview(
                    youtubeId: $youtubeId,
                    title: $this->requireString($entry, 'title'),
                    description: $this->requireString($entry, 'description'),
                    startSeconds: $startSeconds,
                    sortOrder: $sortOrder,
                );
            }

            return $interviews;
        } catch (InvalidArgumentException $exception) {
            throw new ContentSourceException(
                sprintf('Invalid interviews content in %s: %s', $path, $exception->getMessage()),
                previous: $exception,
            );
        }
    }

    /**
     * @return list<Article>|null
     */
    private function readArticlesDirectory(string $directory): ?array
    {
        if (! is_dir($directory)) {
            return null;
        }

        $articles = [];
        $seenSlugs = [];
        foreach ($this->listProseFiles($directory) as $filePath) {
            $doc = $this->parseFile($filePath, ProseCleaningMode::Article);
            $meta = $doc->frontmatter;

            $slug = new ArchiveSlug($this->requireString($meta, 'slug'));
            if (isset($seenSlugs[$slug->value])) {
                throw new ContentSourceException(sprintf('Duplicate article slug "%s" in %s.', $slug->value, $directory));
            }
            $seenSlugs[$slug->value] = true;

            $title = $this->requireString($meta, 'title');
            $bodyHtml = $doc->bodyHtml;
            $plainText = HtmlPlainTextExtractor::extract($bodyHtml);
            $excerpt = isset($meta['excerpt']) && is_string($meta['excerpt']) && trim($meta['excerpt']) !== ''
                ? trim($meta['excerpt'])
                : ExcerptGenerator::fromPlainText($plainText);

            $articles[] = new Article(
                slug: $slug,
                title: $title,
                bodyHtml: $bodyHtml,
                plainText: $plainText,
                excerpt: $excerpt,
                normalizedSearchText: ArabicTextNormalizer::normalize($title.' '.$plainText),
                authorSignature: $this->optionalString($meta, 'author_signature'),
                sortOrder: $this->requireInt($meta, 'sort_order'),
                publishedAt: $this->optionalDateTime($meta, 'published_at', $filePath),
                legacySlugs: $this->optionalStringList($meta, 'legacy_slugs', $filePath),
            );
        }

        usort($articles, static fn (Article $a, Article $b): int => $a->sortOrder <=> $b->sortOrder);

        return $articles;
    }

    /**
     * @return list<EditorialEssay>|null
     */
    private function readEssaysDirectory(string $directory): ?array
    {
        if (! is_dir($directory)) {
            return null;
        }

        $essays = [];
        $seenSlugs = [];
        foreach ($this->listProseFiles($directory) as $filePath) {
            $doc = $this->parseFile($filePath, ProseCleaningMode::EditorialEssay);
            $meta = $doc->frontmatter;

            $slug = new ArchiveSlug($this->requireString($meta, 'slug'));
            if (isset($seenSlugs[$slug->value])) {
                throw new ContentSourceException(sprintf('Duplicate editorial essay slug "%s" in %s.', $slug->value, $directory));
            }
            $seenSlugs[$slug->value] = true;

            $title = $this->requireString($meta, 'title');
            $hubValue = $this->requireString($meta, 'contextual_hub');
            try {
                $hub = EditorialEssayHub::from($hubValue);
            } catch (ValueError $exception) {
                throw new ContentSourceException(
                    sprintf('Invalid contextual_hub "%s" in %s.', $hubValue, $filePath),
                    previous: $exception,
                );
            }

            $bodyHtml = $doc->bodyHtml;
            $plainText = HtmlPlainTextExtractor::extract($bodyHtml);
            $excerpt = isset($meta['excerpt']) && is_string($meta['excerpt']) && trim($meta['excerpt']) !== ''
                ? trim($meta['excerpt'])
                : ExcerptGenerator::fromPlainText($plainText);

            $essays[] = new EditorialEssay(
                slug: $slug,
                title: $title,
                contextualHub: $hub,
                bodyHtml: $bodyHtml,
                plainText: $plainText,
                excerpt: $excerpt,
                normalizedSearchText: ArabicTextNormalizer::normalize($title.' '.$plainText),
                publishedAt: $this->optionalDateTime($meta, 'published_at', $filePath),
                legacySlugs: $this->optionalStringList($meta, 'legacy_slugs', $filePath),
            );
        }

        return $essays;
    }

    /**
     * @return list<PoetryLetter>|null
     */
    private function readPoemsDirectory(string $directory): ?array
    {
        if (! is_dir($directory)) {
            return null;
        }

        $letters = [];
        $seenSlugs = [];
        foreach ($this->listProseFiles($directory) as $filePath) {
            $doc = $this->parseFile($filePath, ProseCleaningMode::PoetryLetter);
            $meta = $doc->frontmatter;

            $slug = new ArchiveSlug($this->requireString($meta, 'slug'));
            if (isset($seenSlugs[$slug->value])) {
                throw new ContentSourceException(sprintf('Duplicate poetry letter slug "%s" in %s.', $slug->value, $directory));
            }
            $seenSlugs[$slug->value] = true;

            $letterName = $this->requireString($meta, 'letter_name');
            $title = $this->requireString($meta, 'title');
            $bodyHtml = $doc->bodyHtml;
            $plainText = HtmlPlainTextExtractor::extract($bodyHtml);

            $letters[] = new PoetryLetter(
                slug: $slug,
                letterName: $letterName,
                title: $title,
                bodyHtml: $bodyHtml,
                plainText: $plainText,
                normalizedSearchText: ArabicTextNormalizer::normalize($title.' '.$letterName.' '.$plainText),
                sortOrder: $this->requireInt($meta, 'sort_order'),
                legacySlugs: $this->optionalStringList($meta, 'legacy_slugs', $filePath),
            );
        }

        usort($letters, static fn (PoetryLetter $a, PoetryLetter $b): int => $a->sortOrder <=> $b->sortOrder);

        return $letters;
    }

    /**
     * @return list<string>
     */
    private function listProseFiles(string $directory): array
    {
        $entries = scandir($directory);
        if ($entries === false) {
            throw new ContentSourceException(sprintf('Unable to read directory: %s', $directory));
        }

        $files = [];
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
                $files[] = $fullPath;
            }
        }

        sort($files, SORT_STRING);

        return $files;
    }

    private function parseFile(string $filePath, ProseCleaningMode $cleaningMode): FrontmatterDocument
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            throw new ContentSourceException(sprintf('Unable to read content file: %s', $filePath));
        }

        $isMarkdown = strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'md';

        return $this->frontmatterParser->parse($raw, $isMarkdown, $filePath, $cleaningMode);
    }

    /**
     * @param  array<mixed, mixed>  $data
     */
    private function buildPublication(array $data): Publication
    {
        $coverData = $this->requireArray($data, 'cover');
        $legacyPdfPath = null;
        if (array_key_exists('legacy_pdf_path', $data) && $data['legacy_pdf_path'] !== null) {
            if (! is_string($data['legacy_pdf_path'])) {
                throw new ContentSourceException('Expected string or null at key "legacy_pdf_path".');
            }
            $legacyPdfPath = $data['legacy_pdf_path'];
        }

        return new Publication(
            slug: $this->requireString($data, 'slug'),
            type: PublicationType::from($this->requireString($data, 'type')),
            title: $this->requireString($data, 'title'),
            cover: new CoverImage(
                fallbackPath: $this->requireString($coverData, 'path'),
                webpPath: $this->requireString($coverData, 'webp'),
                width: $this->requireInt($coverData, 'width'),
                height: $this->requireInt($coverData, 'height'),
            ),
            pdfPath: $this->requireString($data, 'pdf_path'),
            pdfSizeBytes: $this->requireInt($data, 'pdf_size_bytes'),
            legacyPdfPath: $legacyPdfPath,
            sortOrder: $this->requireInt($data, 'sort_order'),
        );
    }

    /**
     * @return array<mixed, mixed>
     */
    private function parseYamlMapping(string $path): array
    {
        try {
            $parsed = Yaml::parseFile($path);
        } catch (ParseException $exception) {
            throw new ContentSourceException(
                sprintf('Failed to parse YAML file %s: %s', $path, $exception->getMessage()),
                previous: $exception,
            );
        }

        if (! is_array($parsed)) {
            throw new ContentSourceException(sprintf('Expected a YAML mapping in %s.', $path));
        }

        return $parsed;
    }

    /**
     * @param  array<mixed, mixed>  $data
     */
    private function buildAuthorProfile(array $data): AuthorProfile
    {
        $portraitData = $this->requireArray($data, 'portrait');
        $rawParagraphs = $this->requireArray($data, 'biography_paragraphs');
        $rawQuotes = $this->requireArray($data, 'curated_quotes');
        $rawStats = $this->requireArray($data, 'career_stats');

        $paragraphs = [];
        foreach ($rawParagraphs as $index => $paragraph) {
            if (! is_string($paragraph)) {
                throw new ContentSourceException(sprintf('author_profile.biography_paragraphs[%s] must be a string.', (string) $index));
            }
            $paragraphs[] = $paragraph;
        }

        $quotes = [];
        foreach ($rawQuotes as $index => $quote) {
            if (! is_string($quote)) {
                throw new ContentSourceException(sprintf('author_profile.curated_quotes[%s] must be a string.', (string) $index));
            }
            $quotes[] = new CuratedQuote($quote);
        }

        $stats = [];
        foreach ($rawStats as $index => $stat) {
            if (! is_array($stat)) {
                throw new ContentSourceException(sprintf('author_profile.career_stats[%s] must be a mapping.', (string) $index));
            }

            $stats[] = new CareerStat(
                label: $this->requireString($stat, 'label'),
                value: $this->requireInt($stat, 'value'),
                icon: $this->requireString($stat, 'icon'),
            );
        }

        return new AuthorProfile(
            fullName: $this->requireString($data, 'full_name'),
            heroTitle: $this->requireString($data, 'hero_title'),
            heroSubtitle: $this->requireString($data, 'hero_subtitle'),
            birthDate: $this->requireString($data, 'birth_date'),
            socialStatus: $this->requireString($data, 'social_status'),
            biographyParagraphs: $paragraphs,
            portrait: new PortraitImage(
                fallbackPath: $this->requireString($portraitData, 'fallback'),
                webpPath: $this->requireString($portraitData, 'webp'),
                alt: $this->requireString($portraitData, 'alt'),
            ),
            curatedQuotes: $quotes,
            careerStats: $stats,
        );
    }

    /**
     * @param  array<mixed, mixed>  $data
     */
    private function buildPrivacyPolicy(array $data): PrivacyPolicy
    {
        $rawBodyHtml = $this->requireString($data, 'body_html');
        $cleaned = $this->htmlCleaner->clean($rawBodyHtml, ProseCleaningMode::PrivacyPolicy);
        $bodyHtml = $cleaned->bodyHtml;
        $plainText = isset($data['plain_text']) && is_string($data['plain_text']) && trim($data['plain_text']) !== ''
            ? $data['plain_text']
            : HtmlPlainTextExtractor::extract($bodyHtml);

        return new PrivacyPolicy(
            title: $this->requireString($data, 'title'),
            subtitle: $this->requireString($data, 'subtitle'),
            description: $this->requireString($data, 'description'),
            bodyHtml: $bodyHtml,
            plainText: $plainText,
        );
    }

    /**
     * @param  array<mixed, mixed>  $source
     * @return array<mixed, mixed>
     */
    private function requireArray(array $source, string $key): array
    {
        if (! isset($source[$key]) || ! is_array($source[$key])) {
            throw new ContentSourceException(sprintf('Expected mapping or list at key "%s".', $key));
        }

        return $source[$key];
    }

    /**
     * @param  array<mixed, mixed>  $source
     */
    private function requireString(array $source, string $key): string
    {
        if (! isset($source[$key]) || ! is_string($source[$key])) {
            throw new ContentSourceException(sprintf('Expected string at key "%s".', $key));
        }

        return $source[$key];
    }

    /**
     * @param  array<mixed, mixed>  $source
     */
    private function optionalString(array $source, string $key): ?string
    {
        if (! array_key_exists($key, $source) || $source[$key] === null) {
            return null;
        }

        if (! is_string($source[$key])) {
            throw new ContentSourceException(sprintf('Expected string or null at key "%s".', $key));
        }

        $trimmed = trim($source[$key]);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @param  array<mixed, mixed>  $source
     */
    private function requireInt(array $source, string $key): int
    {
        if (! isset($source[$key]) || ! is_int($source[$key])) {
            throw new ContentSourceException(sprintf('Expected integer at key "%s".', $key));
        }

        return $source[$key];
    }

    /**
     * @param  array<mixed, mixed>  $source
     */
    private function optionalDateTime(array $source, string $key, string $filePath): ?DateTimeImmutable
    {
        $raw = $this->optionalString($source, $key);
        if ($raw === null) {
            return null;
        }

        try {
            return new DateTimeImmutable($raw);
        } catch (\Exception $exception) {
            throw new ContentSourceException(
                sprintf('Invalid datetime "%s" at key "%s" in %s.', $raw, $key, $filePath),
                previous: $exception,
            );
        }
    }

    /**
     * @param  array<mixed, mixed>  $source
     * @return list<string>
     */
    private function optionalStringList(array $source, string $key, string $filePath): array
    {
        if (! array_key_exists($key, $source) || $source[$key] === null) {
            return [];
        }

        if (! is_array($source[$key])) {
            throw new ContentSourceException(sprintf('Expected list at key "%s" in %s.', $key, $filePath));
        }

        $result = [];
        foreach ($source[$key] as $index => $item) {
            if (! is_string($item)) {
                throw new ContentSourceException(sprintf('Expected string at %s[%s] in %s.', $key, (string) $index, $filePath));
            }
            $result[] = $item;
        }

        return $result;
    }
}
