<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Src\Archive\Application\LegacyRedirectResolver;
use Src\Archive\Infrastructure\Query\CachedArchiveCatalog;

const BASELINE_JSON_PATH = 'C:/wt/aks/notes/legacy-characterization-baseline.json';

/**
 * @return array{
 *     pages: array{published_pages: list<array{slug: string, encoded_query_slug: string, request_path: string, glossary_category: string}>},
 *     pdf_reader: array{live_publications: list<array{pdf_path: string, request_path: string, title: string}>},
 *     download: array{live_publications: list<array{pdf_path: string, request_path: string, title: string}>}
 * }
 */
function loadLegacyBaseline(): array
{
    expect(is_file(BASELINE_JSON_PATH))->toBeTrue('Expected legacy baseline fixture at '.BASELINE_JSON_PATH);

    $raw = (string) file_get_contents(BASELINE_JSON_PATH);
    if (str_starts_with($raw, "\xFF\xFE")) {
        $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
    } elseif (str_starts_with($raw, "\xFE\xFF")) {
        $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
    } elseif (str_starts_with($raw, "\xEF\xBB\xBF")) {
        $raw = substr($raw, 3);
    }

    /** @var array{
     *     pages: array{published_pages: list<array{slug: string, encoded_query_slug: string, request_path: string, glossary_category: string}>},
     *     pdf_reader: array{live_publications: list<array{pdf_path: string, request_path: string, title: string}>},
     *     download: array{live_publications: list<array{pdf_path: string, request_path: string, title: string}>}
     * } $decoded */
    $decoded = json_decode(
        $raw,
        true,
        512,
        JSON_THROW_ON_ERROR,
    );

    return $decoded;
}

it('301-redirects all 72 published legacy pages from the characterization baseline to live 200 canonical routes', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $baseline = loadLegacyBaseline();
    $publishedPages = $baseline['pages']['published_pages'];

    expect($publishedPages)->toHaveCount(72);

    foreach ($publishedPages as $page) {
        $response = $this->get($page['request_path']);

        $response->assertStatus(301);

        $location = (string) $response->headers->get('Location');
        expect($location)->not->toBe('')
            ->and($location)->not->toContain('page.php');

        $path = (string) parse_url($location, PHP_URL_PATH);
        expect($path)->toMatch('/^\/[a-z0-9\-\/]*$/');

        $this->get($location)->assertOk();
    }
});

it('301-redirects all 8 live Publication PDF reader and download legacy URLs from the characterization baseline to live 200 routes', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $baseline = loadLegacyBaseline();
    $readerItems = $baseline['pdf_reader']['live_publications'];
    $downloadItems = $baseline['download']['live_publications'];

    expect($readerItems)->toHaveCount(8)
        ->and($downloadItems)->toHaveCount(8);

    foreach ($readerItems as $item) {
        $response = $this->get($item['request_path']);

        $response->assertStatus(301);

        $location = (string) $response->headers->get('Location');
        $path = (string) parse_url($location, PHP_URL_PATH);

        expect($path)->toMatch('/^\/publications\/[a-z0-9-]+\/read$/');

        $this->get($location)->assertOk();
    }

    foreach ($downloadItems as $item) {
        $response = $this->get($item['request_path']);

        $response->assertStatus(301);

        $location = (string) $response->headers->get('Location');
        $path = (string) parse_url($location, PHP_URL_PATH);

        expect($path)->toMatch('/^\/publications\/[a-z0-9-]+\/download$/');

        $this->get($location)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
});

it('301-redirects /index.php, bare legacy slugs, case variants, unsuffixed aliases, leaked attachments, and all 3 essay encodings to 200 canonical routes', function (string $legacyUrl, string $expectedPath): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get($legacyUrl);

    $response
        ->assertStatus(301)
        ->assertRedirect($expectedPath);

    $this->get($expectedPath)->assertOk();
})->with([
    'index.php' => ['/index.php', '/'],
    'uppercase Books bare' => ['/Books', '/books'],
    'uppercase Books with trailing slash' => ['/Books/', '/books'],
    'page.php uppercase Books' => ['/page.php?slug=Books', '/books'],
    'dawawin bare' => ['/dawawin', '/diwans'],
    'dawawin trailing slash' => ['/dawawin/', '/diwans'],
    'literature-works bare' => ['/literature-works', '/literature'],
    'art-works bare' => ['/art-works', '/artworks'],
    'contact-us bare' => ['/contact-us', '/contact'],
    'privacy-policy bare' => ['/privacy-policy', '/privacy'],
    'leaked attachment artwork-76 query' => ['/page.php?slug=artwork-76', '/artworks'],
    'leaked attachment artwork-77 query' => ['/page.php?slug=artwork-77', '/artworks'],
    'leaked attachment artwork-76 bare' => ['/artwork-76', '/artworks'],
    'leaked attachment artwork-77 bare' => ['/artwork-77', '/artworks'],
    'unsuffixed articles24 query' => ['/page.php?slug=articles24', '/articles/demagoguery'],
    'unsuffixed articles25 query' => ['/page.php?slug=articles25', '/articles/ibb-governorate-reserve'],
    'suffixed articles24-2 bare' => ['/articles24-2', '/articles/demagoguery'],
    'unsuffixed articles24 bare' => ['/articles24', '/articles/demagoguery'],
    'unsuffixed poems9 query' => ['/page.php?slug=poems9', '/poems/ra'],
    'unsuffixed poems10 query' => ['/page.php?slug=poems10', '/poems/zay'],
    'unsuffixed poems13 query' => ['/page.php?slug=poems13', '/poems/sad'],
    'unsuffixed poems18 query' => ['/page.php?slug=poems18', '/poems/ghayn'],
    'unsuffixed poems20 query' => ['/page.php?slug=poems20', '/poems/qaf'],
    'unsuffixed poems25 query' => ['/page.php?slug=poems25', '/poems/haa'],
    'unsuffixed poems9 bare' => ['/poems9', '/poems/ra'],
    'suffixed poems9-2 bare' => ['/poems9-2', '/poems/ra'],
    'essay taqdimat double-encoded query' => ['/page.php?slug=%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa', '/essays/taqdimat'],
    'essay taqdimat single-encoded query' => ['/page.php?slug=%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa', '/essays/taqdimat'],
    'essay taqdimat raw UTF-8 query' => ['/page.php?slug=تقديمات', '/essays/taqdimat'],
    'essay taqdimat encoded bare' => ['/%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa', '/essays/taqdimat'],
    'essay taqdimat double-encoded bare' => ['/%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa', '/essays/taqdimat'],
    'essay taqdimat raw UTF-8 bare' => ['/تقديمات', '/essays/taqdimat'],
    'essay typo slug raw query' => ['/page.php?slug=بذة-عن-الفنان', '/essays/nubdhah-an-al-fannan'],
    'essay typo slug single-encoded query' => ['/page.php?slug=%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86', '/essays/nubdhah-an-al-fannan'],
    'essay typo slug bare' => ['/بذة-عن-الفنان', '/essays/nubdhah-an-al-fannan'],
    'essay corrected title raw query' => ['/page.php?slug=نبذة-عن-الفنان', '/essays/nubdhah-an-al-fannan'],
    'essay corrected title single-encoded query' => ['/page.php?slug=%d9%86%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86', '/essays/nubdhah-an-al-fannan'],
    'essay corrected title bare' => ['/نبذة-عن-الفنان', '/essays/nubdhah-an-al-fannan'],
    'essay dirasah underscore query' => ['/page.php?slug=دراسة_نقدية', '/essays/dirasah-naqdiyah'],
    'essay dirasah hyphen query' => ['/page.php?slug=دراسة-نقدية', '/essays/dirasah-naqdiyah'],
    'essay dirasah underscore bare' => ['/دراسة_نقدية', '/essays/dirasah-naqdiyah'],
    'essay dirasah hyphen bare' => ['/دراسة-نقدية', '/essays/dirasah-naqdiyah'],
    'essay muqaddimah-tarifiyah single-encoded' => ['/page.php?slug=%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9', '/essays/muqaddimah-tarifiyah'],
    'essay muqaddimat-al-mukhtarat raw UTF-8' => ['/page.php?slug=مقدمة-المختارات', '/essays/muqaddimat-al-mukhtarat'],
]);

it('preserves ?view=mobile|desktop|natural across 301 redirects only when explicitly present and valid', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/index.php?view=mobile')
        ->assertStatus(301)
        ->assertRedirect('/?view=mobile');

    $this->get('/page.php?slug=books&view=desktop')
        ->assertStatus(301)
        ->assertRedirect('/books?view=desktop');

    $this->get('/Books?view=natural')
        ->assertStatus(301)
        ->assertRedirect('/books?view=natural');

    $bookPdf = '2025%2F02%2Fd8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf';

    $this->get('/pdf-reader.php?file='.$bookPdf.'&view=mobile')
        ->assertStatus(301)
        ->assertRedirect('/publications/mahrajan-al-huruf/read?view=mobile');

    $this->get('/download.php?file='.$bookPdf.'&view=mobile')
        ->assertStatus(301)
        ->assertRedirect('/publications/mahrajan-al-huruf/download');

    // Invalid ?view= values must be stripped
    $this->get('/page.php?slug=books&view=tablet')
        ->assertStatus(301)
        ->assertRedirect('/books');

    // Session view_mode alone must NOT inject ?view= into a redirect URL
    $this->withSession(['view_mode' => 'mobile'])
        ->get('/page.php?slug=dawawin')
        ->assertStatus(301)
        ->assertRedirect('/diwans');
});

it('returns 404 (never soft-redirecting to /) for unknown legacy slugs, traversal probes, and unregistered PDFs', function (string $invalidUrl): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get($invalidUrl);

    $response
        ->assertNotFound()
        ->assertSee('404', false)
        ->assertSee('الصفحة غير موجودة', false);
})->with([
    'page.php missing slug' => ['/page.php'],
    'page.php empty slug' => ['/page.php?slug='],
    'page.php unknown slug' => ['/page.php?slug=definitely-does-not-exist'],
    'page.php array slug' => ['/page.php?slug[]=books'],
    'page.php traversal' => ['/page.php?slug=../database.sqlite'],
    'pdf-reader.php missing file' => ['/pdf-reader.php'],
    'pdf-reader.php empty file' => ['/pdf-reader.php?file='],
    'pdf-reader.php traversal' => ['/pdf-reader.php?file=../database.sqlite'],
    'pdf-reader.php encoded traversal' => ['/pdf-reader.php?file=..%2Fdatabase.sqlite'],
    'pdf-reader.php unknown pdf' => ['/pdf-reader.php?file=2025/02/nonexistent.pdf'],
    'pdf-reader.php unlinked duplicate pdf' => ['/pdf-reader.php?file=2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a91.pdf'],
    'download.php missing file' => ['/download.php'],
    'download.php traversal' => ['/download.php?file=../database.sqlite'],
    'download.php env traversal' => ['/download.php?file=..%2F.env'],
    'download.php unknown pdf' => ['/download.php?file=2025/02/nonexistent.pdf'],
    'download.php array file' => ['/download.php?file[]=2025/02/test.pdf'],
    'fallback unknown bare slug' => ['/unknown-legacy-slug-xyz'],
    'fallback unknown nested route' => ['/articles/does-not-exist-anywhere'],
    'fallback encoded traversal' => ['/..%2Fdatabase.sqlite'],
]);

it('does not interfere with canonical routes, Inquiries /contact, or /api/* JSON 404 responses', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/contact')->assertOk();
    $this->get('/api/articles')->assertOk();
    $this->get('/api/search?q='.urlencode('إب'))->assertOk();

    $this->get('/api/does-not-exist')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});

it('caches the legacy redirect map using archive.cache_version and refreshes automatically on archive:sync', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $resolver = app(LegacyRedirectResolver::class);
    expect($resolver->resolveSlug('articles1'))->toBe('/articles/yahya-ahmed-al-shuaibi');

    $versionBefore = Cache::get(CachedArchiveCatalog::VERSION_KEY, 1);

    // Mutate DB directly without bumping cache version: cached redirect still serves old mapping.
    DB::table('archive_articles')
        ->where('slug', 'yahya-ahmed-al-shuaibi')
        ->update(['legacy_slugs' => json_encode(['articles1', 'articles-temp-alias'])]);

    expect($resolver->resolveSlug('articles-temp-alias'))->toBeNull();

    // Bumping archive.cache_version invalidates the cached redirect map immediately.
    Cache::forever(CachedArchiveCatalog::VERSION_KEY, (is_int($versionBefore) ? $versionBefore : 1) + 1);

    expect($resolver->resolveSlug('articles-temp-alias'))->toBe('/articles/yahya-ahmed-al-shuaibi');
});
