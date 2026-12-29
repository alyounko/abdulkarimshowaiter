<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Src\Archive\Domain\Publication\Publication;
use Src\Archive\Domain\Publication\PublicationType;
use Src\Archive\Infrastructure\Content\LegacyPublicationExtractor;

/**
 * Builds a temporary legacy SQLite database + media directory mirror using the curated
 * files in public/media/publications so the test runs deterministically in any environment.
 *
 * @return array{sqlitePath: string, mediaRoot: string, tempRoot: string}
 */
function buildTempLegacyPublicationFixture(): array
{
    $tempRoot = storage_path('framework/testing/legacy-pub-'.uniqid());
    $mediaDir = $tempRoot.DIRECTORY_SEPARATOR.'2025'.DIRECTORY_SEPARATOR.'02';
    File::ensureDirectoryExists($mediaDir);

    $booksHtml = <<<'HTML'
<!-- wp:columns -->
<div class="wp-block-columns">
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/5-1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading has-text-align-center is-service-name"><strong>مهرجان الحروف</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading has-text-align-center is-service-name">شعر الحلاج وفلسفته</h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/untitled-design92.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading has-text-align-center is-service-name"> الأعراض والعلامات الطبية -  كتاب طبي </h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf">تنزيل</a></div>
  </div>
</div>
<!-- /wp:columns -->
HTML;

    $diwansHtml = <<<'HTML'
<!-- wp:columns -->
<div class="wp-block-columns">
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/untitled-design91.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان هلال الغربة</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/2-3.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان رحيل في أبعاد الأبجدية</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/4-1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان دائرة الملح</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf">تنزيل</a></div>
  </div>
</div>
<div class="wp-block-columns">
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/3-1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان أطباق شعرية</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/photo_2025-02-18_20-55-06.jpg?w=560" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>حوارية شعرية</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf">تنزيل</a></div>
  </div>
</div>
<!-- /wp:columns -->
HTML;

    $curatedToLegacy = [
        'mahrajan-al-huruf.pdf' => 'd8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf',
        'mahrajan-al-huruf-cover.png' => '5-1.png',
        'shir-al-hallaj-wa-falsafatuhu.pdf' => 'd982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf',
        'shir-al-hallaj-wa-falsafatuhu-cover.png' => '1.png',
        'al-arad-wa-al-alamat-al-tibbiyah.pdf' => 'd8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf',
        'al-arad-wa-al-alamat-al-tibbiyah-cover.png' => 'untitled-design92.png',
        'hilal-al-ghurbah.pdf' => 'd987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf',
        'hilal-al-ghurbah-cover.png' => 'untitled-design91.png',
        'rahil-fi-abad-al-abjadiyah.pdf' => 'd8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf',
        'rahil-fi-abad-al-abjadiyah-cover.png' => '2-3.png',
        'dairat-al-milh.pdf' => 'd8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf',
        'dairat-al-milh-cover.png' => '4-1.png',
        'atbaq-shiriyah.pdf' => 'd8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf',
        'atbaq-shiriyah-cover.png' => '3-1.png',
        'hiwariyah-shiriyah.pdf' => 'd8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf',
        'hiwariyah-shiriyah-cover.jpg' => 'photo_2025-02-18_20-55-06.jpg',
    ];

    foreach ($curatedToLegacy as $curated => $legacy) {
        copy(
            public_path('media/publications/'.$curated),
            $mediaDir.DIRECTORY_SEPARATOR.$legacy,
        );
    }

    $sqlitePath = $tempRoot.DIRECTORY_SEPARATOR.'database.sqlite';
    $pdo = new PDO('sqlite:'.$sqlitePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE content (id INTEGER PRIMARY KEY, post_id INTEGER, title TEXT, slug TEXT, content TEXT, post_type TEXT, status TEXT)');

    $stmt = $pdo->prepare('INSERT INTO content (post_id, title, slug, content, post_type, status) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([186, 'الكتب', 'books', $booksHtml, 'page', 'publish']);
    $stmt->execute([172, 'الدواوين', 'dawawin', $diwansHtml, 'page', 'publish']);

    return [
        'sqlitePath' => $sqlitePath,
        'mediaRoot' => $tempRoot,
        'tempRoot' => $tempRoot,
    ];
}

/**
 * @param  list<Publication>  $publications
 */
function assertExtractedEightPublications(array $publications): void
{
    $books = array_values(array_filter(
        $publications,
        static fn (Publication $publication): bool => $publication->type === PublicationType::Book,
    ));
    $diwans = array_values(array_filter(
        $publications,
        static fn (Publication $publication): bool => $publication->type === PublicationType::Diwan,
    ));

    expect($publications)->toHaveCount(8)
        ->and($books)->toHaveCount(3)
        ->and($diwans)->toHaveCount(5);

    // Book #3 double-space typo is normalized
    expect($books[2]->slug)->toBe('al-arad-wa-al-alamat-al-tibbiyah')
        ->and($books[2]->title)->toBe('الأعراض والعلامات الطبية - كتاب طبي')
        ->and($books[2]->title)->not->toContain('  ');

    // Exactly 1 landscape cover (Diwan #5: 560x420) and 7 portrait covers (752x1080)
    $landscapeSlugs = array_values(array_map(
        static fn (Publication $publication): string => $publication->slug,
        array_filter($publications, static fn (Publication $publication): bool => $publication->isLandscapeCover()),
    ));

    expect($landscapeSlugs)->toBe(['hiwariyah-shiriyah'])
        ->and($diwans[4]->cover->width)->toBe(560)
        ->and($diwans[4]->cover->height)->toBe(420)
        ->and($diwans[4]->isLandscapeCover())->toBeTrue();

    foreach ($publications as $publication) {
        if ($publication->slug !== 'hiwariyah-shiriyah') {
            expect($publication->isLandscapeCover())->toBeFalse()
                ->and($publication->cover->width)->toBe(752)
                ->and($publication->cover->height)->toBe(1080);
        }

        // Every curated PDF, original cover, and WebP cover exists in public/media/publications
        expect(is_file(public_path(ltrim($publication->pdfPath, '/'))))->toBeTrue()
            ->and(is_file(public_path(ltrim($publication->cover->fallbackPath, '/'))))->toBeTrue()
            ->and(is_file(public_path(ltrim($publication->cover->webpPath, '/'))))->toBeTrue()
            ->and(filesize(public_path(ltrim($publication->pdfPath, '/'))))->toBe($publication->pdfSizeBytes);
    }
}

it('extracts all 3 Books and 5 Diwans from legacy SQLite HTML with normalized titles and measured cover dimensions', function (): void {
    $fixture = buildTempLegacyPublicationFixture();

    try {
        $extractor = new LegacyPublicationExtractor;
        $publications = $extractor->extractFromLegacySqlite($fixture['sqlitePath'], $fixture['mediaRoot']);

        assertExtractedEightPublications($publications);
    } finally {
        File::deleteDirectory($fixture['tempRoot']);
    }
});

it('extracts identical 8 Publications from a temp copy of the real legacy database.sqlite when available', function (): void {
    $configuredSqlite = getenv('LEGACY_SQLITE_PATH');
    $legacySqlite = is_string($configuredSqlite) && trim($configuredSqlite) !== ''
        ? $configuredSqlite
        : 'c:/wamp64/www/abdulkarimshowaiter/database.sqlite';
    $legacyRepoRoot = dirname($legacySqlite);

    if (! is_file($legacySqlite)) {
        $this->markTestSkipped('External legacy database.sqlite is not present in this environment.');
    }

    $tempDir = storage_path('framework/testing/real-legacy-sqlite-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        $tempSqlite = $tempDir.DIRECTORY_SEPARATOR.'database.sqlite';
        copy($legacySqlite, $tempSqlite);

        $extractor = new LegacyPublicationExtractor;
        $publications = $extractor->extractFromLegacySqlite($tempSqlite, $legacyRepoRoot);

        assertExtractedEightPublications($publications);
    } finally {
        File::deleteDirectory($tempDir);
    }
});
