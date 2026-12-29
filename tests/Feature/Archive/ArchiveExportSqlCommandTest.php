<?php

declare(strict_types=1);

use App\Infrastructure\Export\MariaDbSqlExporter;
use App\Infrastructure\Export\SqlExportMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

it('exports safe archive-only MariaDB 10.6 SQL by default without touching inquiries, cache schema, or migrations', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    // Seed a live production-like inquiry to prove archive-only mode never touches or exports it.
    DB::table('inquiries')->insert([
        'id' => '11111111-1111-4111-8111-111111111111',
        'sender_name' => 'زائر حي في الإنتاج',
        'sender_email' => 'live-visitor@example.com',
        'message' => 'رسالة إنتاجية يجب ألا تُمس أثناء تحديث الأرشيف.',
        'ip_hash' => hash('sha256', '198.51.100.10'),
        'submitted_at' => '2026-12-29 12:00:00',
        'created_at' => '2026-12-29 12:00:00',
        'updated_at' => '2026-12-29 12:00:00',
    ]);

    $outputPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aks-export-archive-only-'.bin2hex(random_bytes(6)).'.sql';

    try {
        $this->artisan('archive:export-sql', ['--output' => $outputPath])
            ->assertSuccessful()
            ->expectsOutputToContain('archive-only');

        expect($outputPath)->toBeFile();
        $sql = (string) file_get_contents($outputPath);

        // MariaDB 10.6 UTF-8 / InnoDB contract and forbidden syntax checks
        expect($sql)
            ->toContain('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;')
            ->toContain('START TRANSACTION;')
            ->toContain('COMMIT;')
            ->not->toContain('utf8mb4_0900_ai_ci')
            ->not->toContain('DEFINER')
            ->not->toContain('AUTOINCREMENT')
            ->not->toContain('PRAGMA');

        // Must NEVER create, drop, truncate, alter, delete, or overwrite inquiries, cache_locks, or migrations
        expect($sql)
            ->not->toMatch('/\b(CREATE|DROP|TRUNCATE|ALTER|DELETE|INSERT|REPLACE|UPDATE)\b[^;]*\binquiries\b/i')
            ->not->toMatch('/\b(CREATE|DROP|TRUNCATE|ALTER|DELETE|INSERT|REPLACE|UPDATE)\b[^;]*\bmigrations\b/i')
            ->not->toMatch('/\b(CREATE|DROP|TRUNCATE|ALTER|DELETE|INSERT|REPLACE|UPDATE)\b[^;]*\bcache_locks\b/i')
            ->not->toMatch('/\b(CREATE|DROP|TRUNCATE|ALTER)\b[^;]*\bcache\b/i')
            ->not->toContain('live-visitor@example.com')
            ->not->toContain('11111111-1111-4111-8111-111111111111');

        // Must refresh all 8 archive_* tables and clear only archive cache keys
        foreach ([
            'archive_author_profiles',
            'archive_privacy_policies',
            'archive_articles',
            'archive_editorial_essays',
            'archive_poetry_letters',
            'archive_publications',
            'archive_gallery_items',
            'archive_interviews',
        ] as $table) {
            expect($sql)
                ->toContain("DELETE FROM `{$table}`;")
                ->toContain("INSERT INTO `{$table}`");
        }

        expect($sql)->toContain("DELETE FROM `cache` WHERE `key` LIKE '%archive.s%' OR `key` LIKE '%archive.cache_version%';");

        // All 10 domain content categories are present in the exported SQL
        expect($sql)
            // 1. Author Profile
            ->toContain('د. عبد الكريم الشويطر')
            // 2. Privacy Policy
            ->toContain('سياسة الخصوصية')
            // 3. Books (3)
            ->toContain('mahrajan-al-huruf')
            ->toContain('shir-al-hallaj-wa-falsafatuhu')
            ->toContain('al-arad-wa-al-alamat-al-tibbiyah')
            // 4. Diwans (5)
            ->toContain('hilal-al-ghurbah')
            ->toContain('rahil-fi-abad-al-abjadiyah')
            ->toContain('dairat-al-milh')
            ->toContain('atbaq-shiriyah')
            ->toContain('hiwariyah-shiriyah')
            // 5. Articles (30)
            ->toContain('yahya-ahmed-al-shuaibi')
            ->toContain('demagoguery')
            ->toContain('ibb-between-past-and-present')
            // 6. Editorial Essays (5)
            ->toContain('taqdimat')
            ->toContain('dirasah-naqdiyah')
            // 7. Poetry Letters (26)
            ->toContain('alif')
            ->toContain('waw')
            // 8. Artworks (77)
            ->toContain('artwork-01')
            ->toContain('artwork-77')
            // 9. AI Portraits (21)
            ->toContain('portrait-01')
            ->toContain('portrait-21')
            // 10. Interviews (8)
            ->toContain('VchLP1GqaNY')
            ->toContain('IWlOCrm_pjY');
    } finally {
        File::delete($outputPath);
    }
});

it('exports full initial cutover MariaDB 10.6 SQL with InnoDB utf8mb4_unicode_ci DDL, all archive rows, and Laravel migrations', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $outputDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aks-export-full-'.bin2hex(random_bytes(6));
    $outputPath = $outputDir.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'cutover.sql';

    try {
        $this->artisan('archive:export-sql', [
            '--mode' => 'full',
            '--output' => $outputPath,
        ])
            ->assertSuccessful()
            ->expectsOutputToContain('full');

        expect($outputPath)->toBeFile();
        $sql = (string) file_get_contents($outputPath);

        expect($sql)
            ->toContain('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;')
            ->toContain('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;')
            ->not->toContain('utf8mb4_0900_ai_ci')
            ->not->toContain('DEFINER')
            ->not->toContain('AUTOINCREMENT')
            ->not->toContain('CHECK (')
            ->not->toContain('DROP TABLE');

        // All 12 required schema tables are created idempotently with InnoDB + utf8mb4_unicode_ci
        foreach ([
            'migrations',
            'cache',
            'cache_locks',
            'inquiries',
            'archive_author_profiles',
            'archive_privacy_policies',
            'archive_articles',
            'archive_editorial_essays',
            'archive_poetry_letters',
            'archive_publications',
            'archive_gallery_items',
            'archive_interviews',
        ] as $table) {
            expect($sql)->toContain("CREATE TABLE IF NOT EXISTS `{$table}` (");
        }

        // Every CREATE TABLE statement uses ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        expect(substr_count($sql, 'CREATE TABLE IF NOT EXISTS `'))->toBe(12)
            ->and(substr_count($sql, 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;'))->toBe(12);

        // Records all 8 Laravel migrations so php artisan migrate parity holds
        foreach ([
            '0001_01_01_000001_create_cache_table',
            '2026_01_01_000001_create_archive_author_profiles_table',
            '2026_01_01_000002_create_archive_privacy_policies_table',
            '2026_01_01_000100_create_archive_prose_tables',
            '2026_01_01_000200_create_archive_publications_table',
            '2026_01_01_000300_create_archive_galleries_table',
            '2026_01_01_000400_create_archive_interviews_table',
            '2026_12_28_000001_create_inquiries_table',
        ] as $migrationName) {
            expect($sql)->toContain($migrationName);
        }

        // Full mode never exports local development inquiries rows
        expect($sql)->not->toContain('INSERT INTO `inquiries`');
    } finally {
        File::deleteDirectory($outputDir);
    }
});

it('properly escapes quotes, backslashes, newlines, and NULL values in MariaDB string literals', function (): void {
    DB::table('archive_interviews')->insert([
        'youtube_id' => 'EscTest1234',
        'title' => "عنوان بـ 'اقتباس' و \\ شرطة مائلة",
        'description' => "السطر الأول\nالسطر الثاني\r\nمع 'علامة'",
        'start_seconds' => null,
        'sort_order' => 99,
        'created_at' => '2026-12-29 00:00:00',
        'updated_at' => '2026-12-29 00:00:00',
    ]);

    /** @var MariaDbSqlExporter $exporter */
    $exporter = app(MariaDbSqlExporter::class);
    $result = $exporter->export(SqlExportMode::ArchiveOnly);

    expect($result->tableRowCounts['archive_interviews'])->toBe(1)
        ->and($result->sql)
        ->toContain("'عنوان بـ \\'اقتباس\\' و \\\\ شرطة مائلة'")
        ->toContain("'السطر الأول\\nالسطر الثاني\\r\\nمع \\'علامة\\''")
        ->toContain(', NULL, 99,');
});

it('exports exact row counts across all 8 archive tables and supports streaming SQL to stdout via --output=-', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    /** @var MariaDbSqlExporter $exporter */
    $exporter = app(MariaDbSqlExporter::class);
    $result = $exporter->export(SqlExportMode::ArchiveOnly);

    expect($result->tableRowCounts)->toBe([
        'archive_author_profiles' => 1,
        'archive_privacy_policies' => 1,
        'archive_articles' => 30,
        'archive_editorial_essays' => 5,
        'archive_poetry_letters' => 26,
        'archive_publications' => 8,
        'archive_gallery_items' => 98,
        'archive_interviews' => 8,
    ])->and($result->totalRows)->toBe(177);

    $this->artisan('archive:export-sql', ['--output' => '-'])
        ->assertSuccessful()
        ->expectsOutputToContain('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;')
        ->expectsOutputToContain('START TRANSACTION;')
        ->expectsOutputToContain('COMMIT;');
});

it('rejects unsupported export modes with a non-zero exit code', function (): void {
    $this->artisan('archive:export-sql', ['--mode' => 'drop-everything'])
        ->assertFailed()
        ->expectsOutputToContain('archive-only');
});

it('keeps exported MariaDB CREATE TABLE columns in exact 1:1 parity with live SQLite migrations across all 12 tables', function (): void {
    /** @var MariaDbSqlExporter $exporter */
    $exporter = app(MariaDbSqlExporter::class);
    $result = $exporter->export(SqlExportMode::Full);

    $expectedTables = [
        'migrations',
        'cache',
        'cache_locks',
        'inquiries',
        'archive_author_profiles',
        'archive_privacy_policies',
        'archive_articles',
        'archive_editorial_essays',
        'archive_poetry_letters',
        'archive_publications',
        'archive_gallery_items',
        'archive_interviews',
    ];

    foreach ($expectedTables as $table) {
        $pattern = sprintf('/CREATE TABLE IF NOT EXISTS `%s` \((.*?)\) ENGINE=InnoDB/s', preg_quote($table, '/'));
        expect(preg_match($pattern, $result->sql, $matches))
            ->toBe(1, "Expected CREATE TABLE DDL for {$table}");

        $exportedColumns = [];
        foreach (explode("\n", $matches[1]) as $line) {
            $trimmed = trim($line);
            if (preg_match('/^`([^`]+)`\s+/', $trimmed, $columnMatch) === 1) {
                $exportedColumns[] = $columnMatch[1];
            }
        }

        /** @var list<object{name: string}> $pragmaRows */
        $pragmaRows = DB::select("PRAGMA table_info(`{$table}`)");
        $liveColumns = array_map(
            static fn (object $row): string => (string) $row->name,
            $pragmaRows,
        );

        expect($exportedColumns)->toBe(
            $liveColumns,
            "Exported MariaDB DDL columns drifted from live SQLite migration schema on table `{$table}`.",
        );
    }
});
