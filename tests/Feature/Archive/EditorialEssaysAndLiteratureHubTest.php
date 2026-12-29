<?php

declare(strict_types=1);

use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

it('serves all 5 Editorial Essays at /essays/{slug} with clean semantic HTML, dates, breadcrumbs, and contextual hub back-links', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $catalog = app(ArchiveCatalog::class);
    expect($catalog->editorialEssays())->toHaveCount(5);

    $expectedEssays = [
        [
            'slug' => 'taqdimat',
            'title' => 'تقديمات',
            'date' => '2025/02/22',
            'hub' => EditorialEssayHub::Diwans,
            'hubPath' => '/diwans',
            'hubLabel' => 'الدواوين',
            'snippet' => 'حسن الدولة',
        ],
        [
            'slug' => 'muqaddimah-tarifiyah',
            'title' => 'مقدمة تعريفية',
            'date' => '2025/03/17',
            'hub' => EditorialEssayHub::Artworks,
            'hubPath' => '/artworks',
            'hubLabel' => 'الأعمال الفنية',
            'snippet' => 'الخط العربي',
        ],
        [
            'slug' => 'nubdhah-an-al-fannan',
            'title' => 'نبذة عن الفنان',
            'date' => '2025/03/17',
            'hub' => EditorialEssayHub::Artworks,
            'hubPath' => '/artworks',
            'hubLabel' => 'الأعمال الفنية',
            'snippet' => 'الرحلة الفنية للدكتور عبدالكريم الشويطر',
        ],
        [
            'slug' => 'muqaddimat-al-mukhtarat',
            'title' => 'مقدمة المختارات',
            'date' => '2025/03/31',
            'hub' => EditorialEssayHub::Poems,
            'hubPath' => '/poems',
            'hubLabel' => 'مختارات من الشعر العربي',
            'snippet' => 'التواصل بين الأجيال',
        ],
        [
            'slug' => 'dirasah-naqdiyah',
            'title' => 'دراسة نقدية',
            'date' => '2025/08/22',
            'hub' => EditorialEssayHub::Literature,
            'hubPath' => '/literature',
            'hubLabel' => 'الأعمال الأدبية',
            'snippet' => 'أمجاد يا عرب',
        ],
    ];

    foreach ($expectedEssays as $expected) {
        expect(route('archive.essays.show', ['slug' => $expected['slug']]))
            ->toEndWith('/essays/'.$expected['slug']);

        $response = $this->get('/essays/'.$expected['slug']);

        $response
            ->assertOk()
            ->assertSee('<h1 class="brand-font display-5 mb-2">'.$expected['title'].'</h1>', false)
            ->assertSee($expected['date'], false)
            ->assertSee($expected['snippet'], false)
            ->assertSee('data-slug="'.$expected['slug'].'"', false)
            ->assertSee('<link rel="canonical" href="http://localhost/essays/'.$expected['slug'].'">', false)
            ->assertSee('aria-label="مسار التنقل"', false)
            ->assertSee('href="'.$expected['hubPath'].'"', false)
            ->assertSee('العودة إلى '.$expected['hubLabel'], false)
            ->assertDontSee('<!-- wp:', false)
            ->assertDontSee('wp-block', false)
            ->assertDontSee('index.php', false)
            ->assertDontSee('page.php', false);
    }

    $this->get('/essays/taqdimat?view=mobile')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/essays/taqdimat">', false);
});

it('returns 404 for unknown Editorial Essay slugs or before essays are synced', function (): void {
    $this->get('/essays/taqdimat')->assertNotFound();

    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/essays/nonexistent-essay')->assertNotFound();
    $this->get('/essays/articles1')->assertNotFound();
});

it('renders GET /literature at visual parity with all 4 section links, curated hub media, Vite assets, and contextual dirasah-naqdiyah link', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    expect(route('archive.literature'))->toEndWith('/literature');

    $response = $this->get('/literature');
    $html = (string) $response->getContent();

    $response
        ->assertOk()
        ->assertSee('<h1 class="literature-title">مجموعة أعمال د.عبد الكريم الشويطر الأدبية</h1>', false)
        ->assertSee('اكتشف اليوم أعماله الأدبية المصنفة بعناية', false)
        ->assertSeeInOrder(['المقالات', 'الدواوين', 'الكتب', 'مختاراتي'])
        ->assertSee('href="/articles"', false)
        ->assertSee('href="/diwans"', false)
        ->assertSee('href="/books"', false)
        ->assertSee('href="/poems"', false)
        ->assertSee('/media/hubs/articles.webp', false)
        ->assertSee('/media/hubs/articles.jpg', false)
        ->assertSee('/media/hubs/diwans.webp', false)
        ->assertSee('/media/hubs/diwans.jpg', false)
        ->assertSee('/media/hubs/books.webp', false)
        ->assertSee('/media/hubs/books.jpg', false)
        ->assertSee('/media/hubs/poems.webp', false)
        ->assertSee('/media/hubs/poems.jpg', false)
        ->assertSee('class="contextual-essays"', false)
        ->assertSee('href="/essays/dirasah-naqdiyah"', false)
        ->assertSee('دراسة نقدية', false)
        ->assertSee('<link rel="canonical" href="http://localhost/literature">', false)
        ->assertSee('class="dropdown-item active fw-bold" href="/literature"', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('page.php', false)
        ->assertDontSee('index.php', false);

    expect(substr_count($html, 'class="hub-card literature-card"'))->toBe(4)
        ->and(substr_count($html, '<picture>'))->toBe(substr_count($html, '</picture>'))
        ->and($html)->toMatch('/\/build\/assets\/literature-[^"]+\.css/')
        ->and($html)->toMatch('/\/build\/assets\/literature-[^"]+\.js/');

    foreach (['articles', 'diwans', 'books', 'poems'] as $name) {
        $jpgPath = public_path("media/hubs/{$name}.jpg");
        $webpPath = public_path("media/hubs/{$name}.webp");

        expect(is_file($jpgPath))->toBeTrue("Missing {$jpgPath}")
            ->and(is_file($webpPath))->toBeTrue("Missing {$webpPath}");

        $jpgInfo = getimagesize($jpgPath);
        $webpInfo = getimagesize($webpPath);

        expect($jpgInfo)->not->toBeFalse()
            ->and($jpgInfo[2])->toBe(IMAGETYPE_JPEG)
            ->and($webpInfo)->not->toBeFalse()
            ->and($webpInfo[2])->toBe(IMAGETYPE_WEBP);
    }

    $this->get('/literature?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/literature">', false);
});

it('surfaces contextual Editorial Essays on /diwans and /artworks while keeping /ai-portraits clean', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/diwans')
        ->assertOk()
        ->assertSee('class="contextual-essays"', false)
        ->assertSee('href="/essays/taqdimat"', false)
        ->assertSee('تقديمات', false)
        ->assertDontSee('href="/essays/dirasah-naqdiyah"', false);

    $this->get('/artworks')
        ->assertOk()
        ->assertSee('class="contextual-essays"', false)
        ->assertSeeInOrder([
            'href="/essays/muqaddimah-tarifiyah"',
            'مقدمة تعريفية',
            'href="/essays/nubdhah-an-al-fannan"',
            'نبذة عن الفنان',
        ], false)
        ->assertDontSee('href="/essays/taqdimat"', false);

    $this->get('/ai-portraits')
        ->assertOk()
        ->assertDontSee('class="contextual-essays"', false);
});

it('omits the contextual essays callout cleanly before archive content is synced', function (): void {
    $this->get('/literature')
        ->assertOk()
        ->assertDontSee('class="contextual-essays"', false);

    $this->get('/diwans')
        ->assertOk()
        ->assertDontSee('class="contextual-essays"', false);

    $this->get('/artworks')
        ->assertOk()
        ->assertDontSee('class="contextual-essays"', false);
});
