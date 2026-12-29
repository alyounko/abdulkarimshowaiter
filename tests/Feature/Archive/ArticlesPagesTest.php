<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Infrastructure\Query\EloquentArchiveCatalog;

it('renders /articles with all 30 canonical Arabic titles in 1..30 order linking to /articles/{slug}', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/articles');

    $response
        ->assertOk()
        ->assertSee('<h1 class="brand-font display-5 mb-2">المقالات</h1>', false)
        ->assertSee('class="articles-grid"', false)
        ->assertSee('class="article-card-link"', false)
        ->assertSee('class="article-card-item"', false)
        ->assertSee('<span class="article-num">01</span>', false)
        ->assertSee('<span class="article-num">24</span>', false)
        ->assertSee('<span class="article-num">25</span>', false)
        ->assertSee('<span class="article-num">30</span>', false)
        ->assertSeeInOrder([
            'الفقيد يحيى أحمد الشعيبي',
            'الأستاذ محمد علي الربادي',
            'الحرف الجديد',
            'الديماغوجية',
            'محمية محافظة إب',
            'مدينة إب بين الماضي والحاضر',
        ])
        ->assertSee('href="/articles/yahya-ahmed-al-shuaibi"', false)
        ->assertSee('href="/articles/demagoguery"', false)
        ->assertSee('href="/articles/ibb-governorate-reserve"', false)
        ->assertSee('href="/articles/ibb-between-past-and-present"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/articles">', false)
        ->assertDontSee('page.php', false)
        ->assertDontSee('index.php', false)
        ->assertDontSee('wp-block', false);

    $html = (string) $response->getContent();
    expect(substr_count($html, 'class="article-card-item"'))->toBe(30);
});

it('excludes ?view= query parameter from canonical link on /articles and /articles/{slug}', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/articles?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/articles">', false);

    $this->get('/articles/demagoguery?view=mobile')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/articles/demagoguery">', false);
});

it('renders empty state gracefully on /articles before any articles are synced', function (): void {
    $this->get('/articles')
        ->assertOk()
        ->assertSee('لا توجد مقالات حالياً', false);
});

it('renders /articles/{slug} with clean semantic HTML, date, non-duplicated author signature, and navigation', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/articles/mohammed-ali-al-rabadi');

    $response
        ->assertOk()
        ->assertSee('<h1 class="brand-font display-5 mb-2">الأستاذ محمد علي الربادي</h1>', false)
        ->assertSee('2025/02/13', false)
        ->assertSee('فتحنا أعيننا على طلعته المهابة', false)
        ->assertSee('class="article-author"', false)
        ->assertSee('د.عبد الكريم الشويطر', false)
        ->assertSee('6/2/2013م', false)
        ->assertSee('id="back-btn"', false)
        ->assertSee('href="/articles"', false)
        ->assertSee('href="/"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/articles/mohammed-ali-al-rabadi">', false)
        ->assertDontSee('<!-- wp:', false)
        ->assertDontSee('wp-block', false)
        ->assertDontSee('wordpress.com', false)
        ->assertDontSee('index.php', false);

    // Ensure embedded author signature block is rendered exactly once (not duplicated)
    $html = (string) $response->getContent();
    expect(substr_count($html, 'class="article-author"'))->toBe(1);
});

it('renders the author signature block automatically when body_html does not already embed article-author', function (): void {
    DB::table('archive_articles')->insert([
        'slug' => 'markdown-authored-article',
        'title' => 'مقال جديد بماركداون',
        'body_html' => '<p>هذا نص مقال <strong>نظيف</strong> مكتوب بماركداون.</p>',
        'plain_text' => 'هذا نص مقال نظيف مكتوب بماركداون.',
        'excerpt' => 'هذا نص مقال نظيف مكتوب بماركداون.',
        'normalized_search_text' => 'هذا نص مقال نظيف مكتوب بماركداون',
        'author_signature' => "د. عبد الكريم الشويطر\n2026/02/01",
        'sort_order' => 31,
        'published_at' => '2026-02-01 12:00:00',
        'legacy_slugs' => json_encode([]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->get('/articles/markdown-authored-article');

    $response
        ->assertOk()
        ->assertSee('هذا نص مقال <strong>نظيف</strong> مكتوب بماركداون.', false)
        ->assertSee('class="article-author"', false)
        ->assertSee('د. عبد الكريم الشويطر', false)
        ->assertSee('2026/02/01', false);

    expect(substr_count((string) $response->getContent(), 'class="article-author"'))->toBe(1);
});

it('returns 404 for unknown article slugs and serves cached article reads until invalidated', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/articles/does-not-exist-anywhere')->assertNotFound();

    // Unknown-slug misses are never cached, so adding that slug makes it immediately reachable without invalidation
    DB::table('archive_articles')->insert([
        'slug' => 'does-not-exist-anywhere',
        'title' => 'مقال مضاف لاحقاً',
        'body_html' => '<p>محتوى جديد</p>',
        'plain_text' => 'محتوى جديد',
        'excerpt' => 'محتوى جديد',
        'normalized_search_text' => 'محتوى جديد',
        'author_signature' => null,
        'sort_order' => 31,
        'published_at' => '2026-03-01 00:00:00',
        'legacy_slugs' => json_encode([]),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->get('/articles/does-not-exist-anywhere')
        ->assertOk()
        ->assertSee('مقال مضاف لاحقاً', false);

    // Warm cache for both index and detail routes
    $this->get('/articles')
        ->assertOk()
        ->assertSee('الفقيد يحيى أحمد الشعيبي', false);

    $this->get('/articles/yahya-ahmed-al-shuaibi')
        ->assertOk()
        ->assertSee('الفقيد يحيى أحمد الشعيبي', false);

    // Mutate DB behind cache
    DB::table('archive_articles')
        ->where('slug', 'yahya-ahmed-al-shuaibi')
        ->update(['title' => 'عنوان معدّل خارج الكاش']);

    // Still served from cache
    $this->get('/articles')
        ->assertOk()
        ->assertSee('الفقيد يحيى أحمد الشعيبي', false)
        ->assertDontSee('عنوان معدّل خارج الكاش', false);

    $this->get('/articles/yahya-ahmed-al-shuaibi')
        ->assertOk()
        ->assertSee('الفقيد يحيى أحمد الشعيبي', false)
        ->assertDontSee('عنوان معدّل خارج الكاش', false);

    // Invalidate cache version key -> fresh DB values appear immediately
    app(ArchiveCacheInvalidator::class)->invalidate();

    $this->get('/articles')
        ->assertOk()
        ->assertSee('عنوان معدّل خارج الكاش', false);

    $this->get('/articles/yahya-ahmed-al-shuaibi')
        ->assertOk()
        ->assertSee('عنوان معدّل خارج الكاش', false);
});

it('rejects mixed-case slugs on canonical article, essay, poetry letter, and publication routes', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $mixedCases = [
        ['/articles/Gaza-Events', 'archive.articles.show'],
        ['/essays/Taqdimat', 'archive.essays.show'],
        ['/poems/Alif', 'archive.poems.show'],
        ['/publications/Mahrajan-Al-Huruf/read', 'archive.publications.read'],
        ['/publications/Mahrajan-Al-Huruf/download', 'archive.publications.download'],
    ];

    foreach ($mixedCases as [$mixedCaseUrl, $canonicalRouteName]) {
        expect($this->get($mixedCaseUrl)->status())->not->toBe(200);

        $matchedRoute = Route::getRoutes()
            ->match(Request::create($mixedCaseUrl, 'GET'));
        expect($matchedRoute->getName())->not->toBe($canonicalRouteName);
    }

    $catalog = app(EloquentArchiveCatalog::class);
    expect($catalog->articleBySlug('Gaza-Events'))->toBeNull()
        ->and($catalog->editorialEssayBySlug('Taqdimat'))->toBeNull()
        ->and($catalog->poetryLetterBySlug('Alif'))->toBeNull()
        ->and($catalog->publicationBySlug('Mahrajan-Al-Huruf'))->toBeNull();
});
