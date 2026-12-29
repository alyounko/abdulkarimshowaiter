<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Import;

use PDO;
use PDOException;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\Import\LegacyProseDataset;
use Src\Archive\Application\Import\LegacyProseRow;
use Src\Archive\Application\Port\LegacyDatabaseReader;
use Src\Archive\Domain\Publication\Publication;
use Src\Archive\Infrastructure\Content\LegacyPublicationExtractor;

final readonly class SqliteLegacyDatabaseReader implements LegacyDatabaseReader
{
    public function __construct(
        private LegacyPublicationExtractor $publicationExtractor = new LegacyPublicationExtractor,
        private ?string $curatedPublicationsDirectory = null,
    ) {}

    /**
     * @return list<Publication>
     */
    public function readPublications(string $sqlitePath, ?string $mediaSourceRoot = null): array
    {
        $resolvedMediaRoot = $mediaSourceRoot !== null && trim($mediaSourceRoot) !== ''
            ? $mediaSourceRoot
            : dirname($sqlitePath);

        return $this->publicationExtractor->extractFromLegacySqlite(
            sqlitePath: $sqlitePath,
            legacyMediaRoot: $resolvedMediaRoot,
            curatedPublicationsDirectory: $this->curatedPublicationsDirectory,
        );
    }

    public function readProseDataset(string $sqlitePath): LegacyProseDataset
    {
        if (! is_file($sqlitePath)) {
            throw new ContentSourceException(sprintf('Legacy SQLite database not found: %s', $sqlitePath));
        }

        try {
            $pdo = new PDO('sqlite:'.$sqlitePath, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $exception) {
            throw new ContentSourceException(
                sprintf('Failed to open legacy SQLite database %s: %s', $sqlitePath, $exception->getMessage()),
                previous: $exception,
            );
        }

        $articlesHubStmt = $pdo->query("SELECT content FROM content WHERE post_id = 468 AND post_type = 'page' LIMIT 1");
        $articlesHubHtml = $articlesHubStmt !== false ? $articlesHubStmt->fetchColumn() : false;
        if (! is_string($articlesHubHtml) || trim($articlesHubHtml) === '') {
            throw new ContentSourceException('Legacy articles hub row (post_id=468) is missing or empty.');
        }

        $articles = $this->fetchRows(
            $pdo,
            "SELECT post_id, slug, title, content, published_date
             FROM content
             WHERE post_type = 'page' AND status = 'publish'
               AND slug LIKE 'articles%' AND slug != 'articles'
             ORDER BY post_id ASC",
        );

        $essays = $this->fetchRows(
            $pdo,
            "SELECT post_id, slug, title, content, published_date
             FROM content
             WHERE post_type = 'page' AND status = 'publish'
               AND post_id IN (1060, 1185, 1194, 1200, 1275)
             ORDER BY post_id ASC",
        );

        // Strictly slug LIKE 'poems%' AND slug != 'poems' (NEVER title LIKE '%حرف%', which would hijack articles16!)
        $letters = $this->fetchRows(
            $pdo,
            "SELECT post_id, slug, title, content, published_date
             FROM content
             WHERE post_type = 'page' AND status = 'publish'
               AND slug LIKE 'poems%' AND slug != 'poems'
             ORDER BY post_id ASC",
        );

        $policies = $this->fetchRows(
            $pdo,
            "SELECT post_id, slug, title, content, published_date
             FROM content
             WHERE post_id = 195 AND post_type = 'page' AND status = 'publish'
             LIMIT 1",
        );

        if ($policies === []) {
            throw new ContentSourceException('Legacy privacy-policy row (post_id=195) is missing.');
        }

        return new LegacyProseDataset(
            articlesHubHtml: $articlesHubHtml,
            articles: $articles,
            editorialEssays: $essays,
            poetryLetters: $letters,
            privacyPolicy: $policies[0],
        );
    }

    /**
     * @return list<LegacyProseRow>
     */
    private function fetchRows(PDO $pdo, string $sql): array
    {
        $stmt = $pdo->query($sql);
        if ($stmt === false) {
            throw new ContentSourceException('Failed to query legacy SQLite content table.');
        }

        $rows = [];
        /** @var array<string, mixed> $record */
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $record) {
            $postId = isset($record['post_id']) && is_numeric($record['post_id']) ? (int) $record['post_id'] : 0;
            $slug = isset($record['slug']) && is_string($record['slug']) ? $record['slug'] : '';
            $title = isset($record['title']) && is_string($record['title']) ? $record['title'] : '';
            $content = isset($record['content']) && is_string($record['content']) ? $record['content'] : '';
            $publishedDate = isset($record['published_date']) && is_string($record['published_date']) && trim($record['published_date']) !== ''
                ? $record['published_date']
                : null;

            $rows[] = new LegacyProseRow(
                postId: $postId,
                slug: $slug,
                title: $title,
                rawHtml: $content,
                publishedDate: $publishedDate,
            );
        }

        return $rows;
    }
}
