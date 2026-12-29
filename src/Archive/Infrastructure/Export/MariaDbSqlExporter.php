<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Export;

use Illuminate\Database\ConnectionInterface;

final readonly class MariaDbSqlExporter
{
    /**
     * Canonical migration names matching database/migrations/ for initial cutover parity.
     *
     * @var list<string>
     */
    private const CANONICAL_MIGRATIONS = [
        '0001_01_01_000001_create_cache_table',
        '2026_01_01_000001_create_archive_author_profiles_table',
        '2026_01_01_000002_create_archive_privacy_policies_table',
        '2026_01_01_000100_create_archive_prose_tables',
        '2026_01_01_000200_create_archive_publications_table',
        '2026_01_01_000300_create_archive_galleries_table',
        '2026_01_01_000400_create_archive_interviews_table',
        '2026_12_28_000001_create_inquiries_table',
    ];

    /**
     * Archive tables and deterministic column definitions exported in both modes.
     *
     * @var array<string, array{columns: list<string>, integerColumns: list<string>}>
     */
    private const ARCHIVE_TABLE_SPECS = [
        'archive_author_profiles' => [
            'columns' => [
                'id',
                'key',
                'full_name',
                'hero_title',
                'hero_subtitle',
                'birth_date',
                'social_status',
                'biography_paragraphs',
                'portrait_fallback_path',
                'portrait_webp_path',
                'portrait_alt',
                'curated_quotes',
                'career_stats',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id'],
        ],
        'archive_privacy_policies' => [
            'columns' => [
                'id',
                'key',
                'title',
                'subtitle',
                'description',
                'body_html',
                'plain_text',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id'],
        ],
        'archive_articles' => [
            'columns' => [
                'id',
                'slug',
                'title',
                'body_html',
                'plain_text',
                'excerpt',
                'normalized_search_text',
                'author_signature',
                'sort_order',
                'published_at',
                'legacy_slugs',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id', 'sort_order'],
        ],
        'archive_editorial_essays' => [
            'columns' => [
                'id',
                'slug',
                'title',
                'contextual_hub',
                'body_html',
                'plain_text',
                'excerpt',
                'normalized_search_text',
                'published_at',
                'legacy_slugs',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id'],
        ],
        'archive_poetry_letters' => [
            'columns' => [
                'id',
                'slug',
                'letter_name',
                'title',
                'body_html',
                'plain_text',
                'normalized_search_text',
                'sort_order',
                'legacy_slugs',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id', 'sort_order'],
        ],
        'archive_publications' => [
            'columns' => [
                'id',
                'slug',
                'type',
                'title',
                'cover_path',
                'cover_webp_path',
                'cover_width',
                'cover_height',
                'is_landscape_cover',
                'pdf_path',
                'pdf_size_bytes',
                'legacy_pdf_path',
                'sort_order',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id', 'cover_width', 'cover_height', 'is_landscape_cover', 'pdf_size_bytes', 'sort_order'],
        ],
        'archive_gallery_items' => [
            'columns' => [
                'id',
                'collection',
                'slug',
                'label',
                'image_path',
                'webp_path',
                'sort_order',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id', 'sort_order'],
        ],
        'archive_interviews' => [
            'columns' => [
                'id',
                'youtube_id',
                'title',
                'description',
                'start_seconds',
                'sort_order',
                'created_at',
                'updated_at',
            ],
            'integerColumns' => ['id', 'start_seconds', 'sort_order'],
        ],
    ];

    public function __construct(
        private ConnectionInterface $database,
    ) {}

    public function export(SqlExportMode $mode): SqlExportResult
    {
        $chunks = [
            $this->buildHeader($mode),
        ];

        if ($mode === SqlExportMode::Full) {
            $chunks[] = $this->buildFullSchemaDdl();
        }

        $chunks[] = "START TRANSACTION;\n";

        if ($mode === SqlExportMode::Full) {
            $chunks[] = $this->buildMigrationSeedStatements();
        }

        $tableRowCounts = [];
        $totalRows = 0;

        foreach (self::ARCHIVE_TABLE_SPECS as $table => $spec) {
            $section = $this->buildArchiveTableSyncSql($table, $spec['columns'], $spec['integerColumns']);
            $chunks[] = $section['sql'];
            $tableRowCounts[$table] = $section['rowCount'];
            $totalRows += $section['rowCount'];
        }

        $chunks[] = $this->buildArchiveCacheInvalidationSql();
        $chunks[] = "COMMIT;\n";

        $sql = implode("\n", $chunks);

        return new SqlExportResult(
            mode: $mode,
            sql: $sql,
            tableRowCounts: $tableRowCounts,
            totalRows: $totalRows,
            bytes: strlen($sql),
        );
    }

    private function buildHeader(SqlExportMode $mode): string
    {
        $modeNote = $mode === SqlExportMode::Full
            ? '-- Mode: full (initial cutover schema DDL + archive content + Laravel migrations)'
            : '-- Mode: archive-only (post-launch safe archive refresh; live visitor tables untouched)';

        return implode("\n", [
            '-- ============================================================================',
            '-- Dr. Abdulkarim Al-Showaiter Archive — MariaDB 10.6 / phpMyAdmin SQL Export',
            $modeNote,
            '-- Target Engine: MariaDB 10.6 | InnoDB | utf8mb4_unicode_ci',
            '-- ============================================================================',
            '',
            'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;',
            "SET SQL_MODE = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';",
            "SET time_zone = '+00:00';",
            '',
        ]);
    }

    private function buildFullSchemaDdl(): string
    {
        // Note: JSON columns use longtext without MariaDB CHECK(json_valid(...)) constraints
        // to avoid InfinityFree phpMyAdmin's confirmed CHECK-constraint export bug (#121971).
        $statements = [
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `inquiries` (
  `id` char(36) NOT NULL,
  `sender_name` varchar(120) NOT NULL,
  `sender_email` varchar(254) NOT NULL,
  `message` text NOT NULL,
  `ip_hash` varchar(64) DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inquiries_submitted_at_index` (`submitted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_author_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(64) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `hero_title` varchar(255) NOT NULL,
  `hero_subtitle` varchar(255) NOT NULL,
  `birth_date` varchar(64) NOT NULL,
  `social_status` varchar(255) NOT NULL,
  `biography_paragraphs` longtext NOT NULL,
  `portrait_fallback_path` varchar(255) NOT NULL,
  `portrait_webp_path` varchar(255) NOT NULL,
  `portrait_alt` varchar(255) NOT NULL,
  `curated_quotes` longtext NOT NULL,
  `career_stats` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_author_profiles_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_privacy_policies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(64) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL,
  `body_html` longtext NOT NULL,
  `plain_text` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_privacy_policies_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_articles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(160) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body_html` longtext NOT NULL,
  `plain_text` longtext NOT NULL,
  `excerpt` text NOT NULL,
  `normalized_search_text` longtext NOT NULL,
  `author_signature` text DEFAULT NULL,
  `sort_order` smallint unsigned NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `legacy_slugs` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_articles_slug_unique` (`slug`),
  KEY `archive_articles_sort_order_index` (`sort_order`),
  KEY `archive_articles_published_at_index` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_editorial_essays` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(160) NOT NULL,
  `title` varchar(255) NOT NULL,
  `contextual_hub` varchar(64) NOT NULL,
  `body_html` longtext NOT NULL,
  `plain_text` longtext NOT NULL,
  `excerpt` text NOT NULL,
  `normalized_search_text` longtext NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `legacy_slugs` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_editorial_essays_slug_unique` (`slug`),
  KEY `archive_editorial_essays_contextual_hub_index` (`contextual_hub`),
  KEY `archive_editorial_essays_published_at_index` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_poetry_letters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(64) NOT NULL,
  `letter_name` varchar(64) NOT NULL,
  `title` varchar(255) NOT NULL,
  `body_html` longtext NOT NULL,
  `plain_text` longtext NOT NULL,
  `normalized_search_text` longtext NOT NULL,
  `sort_order` smallint unsigned NOT NULL,
  `legacy_slugs` longtext NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_poetry_letters_slug_unique` (`slug`),
  KEY `archive_poetry_letters_sort_order_index` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_publications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(120) NOT NULL,
  `type` varchar(16) NOT NULL,
  `title` varchar(255) NOT NULL,
  `cover_path` varchar(255) NOT NULL,
  `cover_webp_path` varchar(255) NOT NULL,
  `cover_width` int unsigned NOT NULL,
  `cover_height` int unsigned NOT NULL,
  `is_landscape_cover` tinyint(1) NOT NULL DEFAULT 0,
  `pdf_path` varchar(255) NOT NULL,
  `pdf_size_bytes` bigint unsigned NOT NULL,
  `legacy_pdf_path` varchar(255) DEFAULT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_publications_slug_unique` (`slug`),
  KEY `archive_publications_legacy_pdf_path_index` (`legacy_pdf_path`),
  KEY `archive_publications_type_sort_order_index` (`type`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_gallery_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `collection` varchar(32) NOT NULL,
  `slug` varchar(128) NOT NULL,
  `label` varchar(255) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `webp_path` varchar(255) NOT NULL,
  `sort_order` int unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_gallery_items_slug_unique` (`slug`),
  KEY `archive_gallery_items_collection_sort_order_index` (`collection`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
            <<<'SQL'
CREATE TABLE IF NOT EXISTS `archive_interviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `youtube_id` varchar(16) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `start_seconds` int unsigned DEFAULT NULL,
  `sort_order` smallint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `archive_interviews_youtube_id_unique` (`youtube_id`),
  KEY `archive_interviews_sort_order_index` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL,
        ];

        return implode("\n\n", $statements)."\n";
    }

    private function buildMigrationSeedStatements(): string
    {
        $migrations = $this->resolveMigrationRecords();
        $lines = ['-- Record Laravel migration history for php artisan migrate parity'];

        foreach ($migrations as $entry) {
            $quotedMigration = $this->quoteString($entry['migration']);
            $lines[] = sprintf(
                'INSERT INTO `migrations` (`migration`, `batch`) SELECT %s, %d FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = %s);',
                $quotedMigration,
                $entry['batch'],
                $quotedMigration,
            );
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @return list<array{migration: string, batch: int}>
     */
    private function resolveMigrationRecords(): array
    {
        $records = [];

        try {
            $rows = $this->database->table('migrations')->orderBy('id')->get();
            foreach ($rows as $row) {
                $rowArray = (array) $row;
                $migration = $rowArray['migration'] ?? null;
                $batch = $rowArray['batch'] ?? 1;

                if (is_string($migration) && $migration !== '') {
                    $records[] = [
                        'migration' => $migration,
                        'batch' => is_numeric($batch) ? (int) $batch : 1,
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall back to canonical migration list if migrations table is unavailable.
        }

        if ($records !== []) {
            return $records;
        }

        return array_map(
            static fn (string $migration): array => ['migration' => $migration, 'batch' => 1],
            self::CANONICAL_MIGRATIONS,
        );
    }

    /**
     * @param  list<string>  $columns
     * @param  list<string>  $integerColumns
     * @return array{sql: string, rowCount: int}
     */
    private function buildArchiveTableSyncSql(string $table, array $columns, array $integerColumns): array
    {
        $rows = $this->database->table($table)->orderBy('id')->get();
        $quotedColumns = implode(', ', array_map(static fn (string $column): string => "`{$column}`", $columns));

        $lines = [
            sprintf('-- Table: %s (%d rows)', $table, $rows->count()),
            sprintf('DELETE FROM `%s`;', $table),
        ];

        $rowCount = 0;
        foreach ($rows as $row) {
            $rowArray = (array) $row;
            $values = [];

            foreach ($columns as $column) {
                $rawValue = $rowArray[$column] ?? null;
                $values[] = $this->formatSqlValue($rawValue, in_array($column, $integerColumns, true));
            }

            $lines[] = sprintf(
                'INSERT INTO `%s` (%s) VALUES (%s);',
                $table,
                $quotedColumns,
                implode(', ', $values),
            );
            $rowCount++;
        }

        return [
            'sql' => implode("\n", $lines)."\n",
            'rowCount' => $rowCount,
        ];
    }

    private function buildArchiveCacheInvalidationSql(): string
    {
        return implode("\n", [
            '-- Invalidate only Archive read-model cache entries (preserves all other cache keys)',
            "DELETE FROM `cache` WHERE `key` LIKE '%archive.s%' OR `key` LIKE '%archive.cache_version%';",
            '',
        ]);
    }

    private function formatSqlValue(mixed $value, bool $isIntegerColumn): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if ($isIntegerColumn && (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', $value) === 1))) {
            return (string) ((int) $value);
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $this->quoteString(is_scalar($value) ? (string) $value : '');
    }

    private function quoteString(string $value): string
    {
        $escaped = strtr($value, [
            '\\' => '\\\\',
            "'" => "\\'",
            "\0" => '\\0',
            "\r" => '\\r',
            "\n" => '\\n',
            "\x1a" => '\\Z',
        ]);

        return "'{$escaped}'";
    }
}
