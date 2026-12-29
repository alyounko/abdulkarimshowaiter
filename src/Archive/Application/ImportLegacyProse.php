<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use DateTimeImmutable;
use InvalidArgumentException;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\Import\LegacyImportReport;
use Src\Archive\Application\Import\LegacyProseCatalogMap;
use Src\Archive\Application\Import\LegacyProseRow;
use Src\Archive\Application\Port\ContentFilesWriter;
use Src\Archive\Application\Port\LegacyDatabaseReader;
use Src\Archive\Domain\Article\Article;
use Src\Archive\Domain\EditorialEssay\EditorialEssay;
use Src\Archive\Domain\Poetry\PoetryLetter;
use Src\Archive\Domain\Text\ArabicTextNormalizer;
use Src\Archive\Domain\Text\ProseCleaningMode;
use Src\Archive\Domain\Text\WordPressHtmlCleaner;
use Src\Archive\Domain\ValueObject\ArchiveSlug;

final readonly class ImportLegacyProse
{
    public function __construct(
        private LegacyDatabaseReader $legacyReader,
        private WordPressHtmlCleaner $cleaner,
        private ContentFilesWriter $filesWriter,
        private ArchiveContentSync $contentSync,
        private string $defaultSourcePath,
        private string $defaultOutputDirectory,
        private ?string $defaultMediaSourceRoot = null,
    ) {}

    public function import(
        ?string $sourceSqlitePath = null,
        ?string $outputDirectory = null,
        ?string $mediaSourceRoot = null,
    ): LegacyImportReport {
        $resolvedSource = $sourceSqlitePath !== null && trim($sourceSqlitePath) !== ''
            ? $sourceSqlitePath
            : $this->defaultSourcePath;

        $resolvedOutput = $outputDirectory !== null && trim($outputDirectory) !== ''
            ? $outputDirectory
            : $this->defaultOutputDirectory;

        $resolvedMediaSource = $mediaSourceRoot !== null && trim($mediaSourceRoot) !== ''
            ? $mediaSourceRoot
            : $this->defaultMediaSourceRoot;

        $dataset = $this->legacyReader->readProseDataset($resolvedSource);
        $publications = $this->legacyReader->readPublications($resolvedSource, $resolvedMediaSource);

        try {
            $articles = $this->buildArticles($dataset->articlesHubHtml, $dataset->articles);
            $essays = $this->buildEditorialEssays($dataset->editorialEssays);
            $letters = $this->buildPoetryLetters($dataset->poetryLetters);
            $cleanedPolicy = $this->cleaner->clean($dataset->privacyPolicy->rawHtml, ProseCleaningMode::PrivacyPolicy);
        } catch (InvalidArgumentException $exception) {
            throw new ContentSourceException(
                sprintf('Legacy prose cleaning or validation failed: %s', $exception->getMessage()),
                previous: $exception,
            );
        }

        $this->filesWriter->writeArchiveFiles(
            outputDirectory: $resolvedOutput,
            articles: $articles,
            editorialEssays: $essays,
            poetryLetters: $letters,
            privacyPolicyBodyHtml: $cleanedPolicy->bodyHtml,
            publications: $publications,
        );

        $syncReport = $this->contentSync->sync($resolvedOutput);

        return new LegacyImportReport(
            sourceSqlitePath: $resolvedSource,
            outputDirectory: $resolvedOutput,
            articlesImported: count($articles),
            editorialEssaysImported: count($essays),
            poetryLettersImported: count($letters),
            publicationsImported: count($publications),
            privacyPolicyImported: true,
            syncReport: $syncReport,
        );
    }

    /**
     * @param  list<LegacyProseRow>  $rows
     * @return list<Article>
     */
    private function buildArticles(string $articlesHubHtml, array $rows): array
    {
        $hubMap = LegacyProseCatalogMap::parseArticlesHubOrder($articlesHubHtml);
        $articles = [];
        $fallbackOrder = count($hubMap) + 1;

        foreach ($rows as $row) {
            $hubEntry = $hubMap[$row->slug] ?? null;
            $sortOrder = $hubEntry !== null ? $hubEntry['sort_order'] : $fallbackOrder++;
            $title = $hubEntry !== null
                ? $hubEntry['title']
                : trim(str_replace('_', ' ', $row->title));

            $cleaned = $this->cleaner->clean($row->rawHtml, ProseCleaningMode::Article);

            $articles[] = new Article(
                slug: new ArchiveSlug(LegacyProseCatalogMap::canonicalArticleSlug($row->slug)),
                title: $title,
                bodyHtml: $cleaned->bodyHtml,
                plainText: $cleaned->plainText,
                excerpt: $cleaned->excerpt,
                normalizedSearchText: ArabicTextNormalizer::normalize($title.' '.$cleaned->plainText),
                authorSignature: $cleaned->authorSignature,
                sortOrder: $sortOrder,
                publishedAt: $this->parseDateTime($row->publishedDate),
                legacySlugs: LegacyProseCatalogMap::articleLegacyAliases($row->slug),
            );
        }

        usort($articles, static fn (Article $a, Article $b): int => $a->sortOrder <=> $b->sortOrder);

        return $articles;
    }

    /**
     * @param  list<LegacyProseRow>  $rows
     * @return list<EditorialEssay>
     */
    private function buildEditorialEssays(array $rows): array
    {
        $essays = [];

        foreach ($rows as $row) {
            $meta = LegacyProseCatalogMap::editorialEssayMeta($row->postId);
            $cleaned = $this->cleaner->clean($row->rawHtml, ProseCleaningMode::EditorialEssay);

            $aliases = array_merge([$row->slug], $meta['aliases']);

            $essays[] = new EditorialEssay(
                slug: new ArchiveSlug($meta['slug']),
                title: $meta['title'],
                contextualHub: $meta['hub'],
                bodyHtml: $cleaned->bodyHtml,
                plainText: $cleaned->plainText,
                excerpt: $cleaned->excerpt,
                normalizedSearchText: ArabicTextNormalizer::normalize($meta['title'].' '.$cleaned->plainText),
                publishedAt: $this->parseDateTime($row->publishedDate),
                legacySlugs: $aliases,
            );
        }

        usort($essays, static fn (EditorialEssay $a, EditorialEssay $b): int => strcmp($a->slug->value, $b->slug->value));

        return $essays;
    }

    /**
     * @param  list<LegacyProseRow>  $rows
     * @return list<PoetryLetter>
     */
    private function buildPoetryLetters(array $rows): array
    {
        $letters = [];

        foreach ($rows as $row) {
            $meta = LegacyProseCatalogMap::poetryLetterMeta($row->slug);
            $cleaned = $this->cleaner->clean($row->rawHtml, ProseCleaningMode::PoetryLetter);

            $letters[] = new PoetryLetter(
                slug: new ArchiveSlug($meta['slug']),
                letterName: $meta['letter_name'],
                title: $meta['title'],
                bodyHtml: $cleaned->bodyHtml,
                plainText: $cleaned->plainText,
                normalizedSearchText: ArabicTextNormalizer::normalize($meta['title'].' '.$meta['letter_name'].' '.$cleaned->plainText),
                sortOrder: $meta['sort_order'],
                legacySlugs: $meta['aliases'],
            );
        }

        usort($letters, static fn (PoetryLetter $a, PoetryLetter $b): int => $a->sortOrder <=> $b->sortOrder);

        return $letters;
    }

    private function parseDateTime(?string $raw): ?DateTimeImmutable
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        return new DateTimeImmutable($raw);
    }
}
