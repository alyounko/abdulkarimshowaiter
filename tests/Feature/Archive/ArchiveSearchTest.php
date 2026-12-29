<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Src\Archive\Application\ArchiveSearch;
use Src\Archive\Domain\Search\ArabicSearchQuery;
use Src\Archive\Domain\Text\ArabicTextNormalizer;
use Src\Archive\Infrastructure\Query\EloquentArchiveSearch;

it('matches synced archive content insensitively across diacritics, hamza, taa marbuta, and alef maqsura', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    // "اب" (without hamza) finds "محمية محافظة إب" and "مدينة إب بين الماضي والحاضر"
    $ibbResponse = $this->get('/api/search?q='.urlencode('اب'));
    $ibbResponse
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

    /** @var list<array{title: string, url: string, excerpt: string, kind: string}> $ibbItems */
    $ibbItems = $ibbResponse->json();
    $ibbUrls = array_column($ibbItems, 'url');

    expect($ibbItems)->not->toBeEmpty()
        ->and($ibbUrls)->toContain('/articles/ibb-governorate-reserve')
        ->and($ibbUrls)->toContain('/articles/ibb-between-past-and-present');

    // "محافظه اب" (taa marbuta -> ه, hamza stripped) finds "محمية محافظة إب" first
    $governorateItems = $this->get('/api/search?q='.urlencode('محافظه اب'))
        ->assertOk()
        ->json();

    expect($governorateItems)->not->toBeEmpty()
        ->and($governorateItems[0]['url'])->toBe('/articles/ibb-governorate-reserve')
        ->and($governorateItems[0]['title'])->toBe('محمية محافظة إب');

    // "حسن الخلق" (no diacritics) finds "حسن الخلق وحسن الخُلق" (has damma)
    $characterItems = $this->get('/api/search?q='.urlencode('حسن الخلق'))
        ->assertOk()
        ->json();

    expect($characterItems)->not->toBeEmpty()
        ->and($characterItems[0]['url'])->toBe('/articles/good-creation-and-character');

    // "شعر" matches diacriticized and plain poetry works across the archive
    $poetryItems = $this->get('/api/search?q='.urlencode('شعر'))
        ->assertOk()
        ->json();

    $poetryUrls = array_column($poetryItems, 'url');
    expect($poetryItems)->not->toBeEmpty()
        ->and($poetryUrls)->toContain('/articles/lyricism-in-poetry');

    // Diacriticized input "الشِّعر" matches the same normalized content as "الشعر"
    $diacriticQueryItems = $this->get('/api/search?q='.urlencode('الشِّعر'))
        ->assertOk()
        ->json();

    expect($diacriticQueryItems)->not->toBeEmpty()
        ->and(array_column($diacriticQueryItems, 'url'))->toContain('/articles/lyricism-in-poetry');
});

it('supports two-character Arabic queries such as إب and أم identically on portable search', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $ibbItems = $this->get('/api/search?q='.urlencode('إب'))
        ->assertOk()
        ->json();

    expect($ibbItems)->not->toBeEmpty()
        ->and(array_column($ibbItems, 'url'))->toContain('/articles/ibb-governorate-reserve')
        ->and(array_column($ibbItems, 'url'))->toContain('/articles/ibb-between-past-and-present')
        ->and(array_column($ibbItems, 'url'))->toContain('/interviews');

    // Two-character word "أم" (normalized "ام") must also return hits
    $ummItems = $this->get('/api/search?q='.urlencode('أم'))
        ->assertOk()
        ->json();

    expect($ummItems)->not->toBeEmpty();
});

it('ranks title matches strictly ahead of body-only matches', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    /** @var list<array{title: string, url: string, excerpt: string, kind: string}> $items */
    $items = $this->get('/api/search?q='.urlencode('إب'))
        ->assertOk()
        ->json();

    expect($items)->not->toBeEmpty();

    $seenBodyOnly = false;
    $titleHitsCount = 0;

    foreach ($items as $item) {
        $titleHasTerm = str_contains(ArabicTextNormalizer::normalize($item['title']), 'اب');
        if ($titleHasTerm) {
            expect($seenBodyOnly)->toBeFalse('Title hit "'.$item['title'].'" ranked after a body-only hit.');
            $titleHitsCount++;
        } else {
            $seenBodyOnly = true;
        }
    }

    expect($titleHitsCount)->toBeGreaterThanOrEqual(2);
});

it('enforces a maximum of 15 results for broad queries', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $items = $this->get('/api/search?q='.urlencode('في'))
        ->assertOk()
        ->json();

    expect($items)->toHaveCount(15);
});

it('returns an empty JSON array for short, empty, or non-string queries', function (string $queryString): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/api/search'.$queryString)
        ->assertOk()
        ->assertExactJson([]);
})->with([
    'missing q' => [''],
    'empty q' => ['?q='],
    'spaces only' => ['?q=%20%20%20'],
    'single ASCII char' => ['?q=a'],
    'single Arabic char' => ['?q='.urlencode('ش')],
    'single Arabic char with diacritic' => ['?q='.urlencode('أَ')],
    'array query param' => ['?q[]=test'],
]);

it('never leaks gallery items or blank attachment pages when searching لوحة', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    // Confirm gallery items actually exist in DB (77 artworks + 21 AI portraits)
    expect(DB::table('archive_gallery_items')->count())->toBe(98);

    /** @var list<array{title: string, url: string, excerpt: string, kind: string}> $items */
    $items = $this->get('/api/search?q='.urlencode('لوحة'))
        ->assertOk()
        ->json();

    expect($items)->not->toBeEmpty();

    $urls = array_column($items, 'url');
    expect($urls)->toContain('/essays/nubdhah-an-al-fannan');

    foreach ($items as $item) {
        expect($item['url'])->not->toContain('artwork-76')
            ->and($item['url'])->not->toContain('artwork-77')
            ->and($item['url'])->not->toStartWith('/artworks')
            ->and($item['url'])->not->toStartWith('/ai-portraits')
            ->and($item['kind'])->not->toBe('artwork')
            ->and($item['kind'])->not->toBe('ai_portrait')
            ->and($item['excerpt'])->not->toBe('')
            ->and($item['excerpt'])->not->toContain('<p>')
            ->and($item['excerpt'])->not->toContain('<strong>');
    }
});

it('searches across all five published archive work types and returns canonical URLs with clean excerpts', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    // 1. Article -> /articles/{slug}
    $articleHits = $this->get('/api/search?q='.urlencode('الديماغوجية'))->assertOk()->json();
    expect($articleHits)->not->toBeEmpty()
        ->and($articleHits[0])->toMatchArray([
            'title' => 'الديماغوجية',
            'url' => '/articles/demagoguery',
            'kind' => 'article',
        ])
        ->and($articleHits[0]['excerpt'])->not->toBe('');

    // 2. Editorial Essay -> /essays/{slug}
    $essayHits = $this->get('/api/search?q='.urlencode('دراسة نقدية'))->assertOk()->json();
    expect($essayHits)->not->toBeEmpty()
        ->and($essayHits[0])->toMatchArray([
            'title' => 'دراسة نقدية',
            'url' => '/essays/dirasah-naqdiyah',
            'kind' => 'essay',
        ]);

    // 3. Poetry Letter -> /poems/{letter}
    $poemHits = $this->get('/api/search?q='.urlencode('حرف الألف'))->assertOk()->json();
    expect($poemHits)->not->toBeEmpty()
        ->and($poemHits[0])->toMatchArray([
            'title' => 'حرف الألف',
            'url' => '/poems/alif',
            'kind' => 'poetry_letter',
        ]);

    // 4. Publication (Book & Diwan) -> /publications/{slug}/read
    $bookHits = $this->get('/api/search?q='.urlencode('مهرجان الحروف'))->assertOk()->json();
    expect($bookHits)->not->toBeEmpty()
        ->and($bookHits[0])->toMatchArray([
            'title' => 'مهرجان الحروف',
            'url' => '/publications/mahrajan-al-huruf/read',
            'kind' => 'book',
        ]);

    $diwanHits = $this->get('/api/search?q='.urlencode('دائرة الملح'))->assertOk()->json();
    expect($diwanHits)->not->toBeEmpty()
        ->and($diwanHits[0])->toMatchArray([
            'title' => 'ديوان دائرة الملح',
            'url' => '/publications/dairat-al-milh/read',
            'kind' => 'diwan',
        ]);

    // 5. Interview -> /interviews
    $interviewHits = $this->get('/api/search?q='.urlencode('اليمن اليوم'))->assertOk()->json();
    expect($interviewHits)->not->toBeEmpty()
        ->and($interviewHits[0])->toMatchArray([
            'title' => 'لقاء مع قناة اليمن اليوم',
            'url' => '/interviews',
            'kind' => 'interview',
        ]);
});

it('escapes SQL LIKE wildcards so %% and __ do not match unrelated archive works', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/api/search?q='.urlencode('%%'))
        ->assertOk()
        ->assertExactJson([]);

    $this->get('/api/search?q='.urlencode('___'))
        ->assertOk()
        ->assertExactJson([]);
});

it('serves identical UTF-8 JSON with canonical URLs from /api/search and backward-compatible /search.php', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    expect(route('archive.api.search'))->toEndWith('/api/search');

    $apiResponse = $this->get('/api/search?q='.urlencode('محمية محافظة إب'));
    $legacyResponse = $this->get('/search.php?q='.urlencode('محمية محافظة إب'));

    $apiResponse
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

    $legacyResponse
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json; charset=UTF-8');

    // Verify raw body contains unescaped UTF-8 Arabic rather than \uXXXX escapes
    expect((string) $apiResponse->getContent())->toContain('محمية محافظة إب')
        ->and((string) $apiResponse->getContent())->not->toContain('\\u0645')
        ->and($legacyResponse->json())->toBe($apiResponse->json());

    // Search endpoints are stateless JSON APIs: zero Set-Cookie headers and 60s public Cache-Control
    expect($apiResponse->headers->getCookies())->toBe([])
        ->and($apiResponse->headers->has('Set-Cookie'))->toBeFalse()
        ->and((string) $apiResponse->headers->get('Cache-Control'))->toContain('public')
        ->and((string) $apiResponse->headers->get('Cache-Control'))->toContain('max-age=60')
        ->and($legacyResponse->headers->getCookies())->toBe([])
        ->and($legacyResponse->headers->has('Set-Cookie'))->toBeFalse()
        ->and((string) $legacyResponse->headers->get('Cache-Control'))->toContain('public')
        ->and((string) $legacyResponse->headers->get('Cache-Control'))->toContain('max-age=60');
});

it('uses portable LIKE ESCAPE syntax for SQLite and MariaDB 10.6', function (): void {
    expect(EloquentArchiveSearch::likeEscapeClause('sqlite'))->toBe("ESCAPE '\\'")
        ->and(EloquentArchiveSearch::likeEscapeClause('mariadb'))->toBe("ESCAPE '\\\\'")
        ->and(EloquentArchiveSearch::likeEscapeClause('mysql'))->toBe("ESCAPE '\\\\'");

    $search = app(ArchiveSearch::class);
    expect($search)->toBeInstanceOf(EloquentArchiveSearch::class)
        ->and($search->search(new ArabicSearchQuery('a')))->toBe([]);
});

it('wires the live navbar search dropdown and Vite bundle to /api/search on public pages', function (): void {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('id="searchWrapper"', false)
        ->assertSee('id="searchToggle"', false)
        ->assertSee('id="globalSearchInput"', false)
        ->assertSee('id="searchResults"', false);

    $manifestPath = public_path('build/manifest.json');
    expect(is_file($manifestPath))->toBeTrue();

    /** @var array<string, array{file: string}> $manifest */
    $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    $appJsFile = public_path('build/'.$manifest['resources/js/app.js']['file']);
    $bundle = (string) file_get_contents($appJsFile);

    expect($bundle)->toContain('/api/search?q=')
        ->and($bundle)->not->toContain('search.php');
});
