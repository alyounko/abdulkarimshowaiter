<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Src\Archive\Application\ArchiveCatalog;

it('syncs 77 Artworks and 21 AI Portraits idempotently and verifies every media pair exists on disk', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    expect(DB::table('archive_gallery_items')->where('collection', 'artwork')->count())->toBe(77)
        ->and(DB::table('archive_gallery_items')->where('collection', 'ai_portrait')->count())->toBe(21);

    $versionAfterFirstSync = Cache::get('archive.cache_version');
    expect($versionAfterFirstSync)->toBeInt()->toBeGreaterThanOrEqual(2);

    $catalog = app(ArchiveCatalog::class);
    $artworks = $catalog->artworks();
    $portraits = $catalog->aiPortraits();

    expect($artworks)->toHaveCount(77)
        ->and($portraits)->toHaveCount(21)
        ->and($artworks[0]->slug)->toBe('artwork-01')
        ->and($artworks[0]->label)->toBe('لوحة 1')
        ->and($artworks[0]->sortOrder)->toBe(1)
        ->and($artworks[76]->slug)->toBe('artwork-77')
        ->and($artworks[76]->label)->toBe('لوحة 77')
        ->and($artworks[76]->sortOrder)->toBe(77)
        ->and($portraits[0]->slug)->toBe('portrait-01')
        ->and($portraits[0]->label)->toBe('بورتريه 1')
        ->and($portraits[0]->sortOrder)->toBe(1)
        ->and($portraits[20]->slug)->toBe('portrait-21')
        ->and($portraits[20]->label)->toBe('بورتريه 21')
        ->and($portraits[20]->sortOrder)->toBe(21);

    // Every single referenced fallback image AND WebP sibling must exist on disk, be non-empty, and be valid
    foreach (array_merge($artworks, $portraits) as $item) {
        $fallbackFile = public_path(ltrim($item->imagePath, '/'));
        $webpFile = public_path(ltrim($item->webpPath, '/'));

        expect(is_file($fallbackFile))->toBeTrue("Missing fallback image: {$item->imagePath}")
            ->and(filesize($fallbackFile))->toBeGreaterThan(0)
            ->and(filesize($fallbackFile))->toBeLessThan(10 * 1024 * 1024)
            ->and(is_file($webpFile))->toBeTrue("Missing WebP image: {$item->webpPath}")
            ->and(filesize($webpFile))->toBeGreaterThan(0)
            ->and(filesize($webpFile))->toBeLessThan(10 * 1024 * 1024);

        $webpInfo = getimagesize($webpFile);
        expect($webpInfo)->not->toBeFalse("Invalid WebP file: {$item->webpPath}")
            ->and($webpInfo[2])->toBe(IMAGETYPE_WEBP);
    }

    // Running archive:sync a second time must be strictly idempotent
    $this->artisan('archive:sync')->assertSuccessful();

    expect(DB::table('archive_gallery_items')->where('collection', 'artwork')->count())->toBe(77)
        ->and(DB::table('archive_gallery_items')->where('collection', 'ai_portrait')->count())->toBe(21)
        ->and(Cache::get('archive.cache_version'))->toBe($versionAfterFirstSync + 1);
});

it('prunes removed gallery items, invalidates cache on update, and rejects malformed YAML safely', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $catalog = app(ArchiveCatalog::class);
    expect($catalog->aiPortraits())->toHaveCount(21);

    $tempDir = storage_path('framework/testing/gallery-sync-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        File::copy(base_path('content/profile.yaml'), $tempDir.'/profile.yaml');
        File::put($tempDir.'/ai-portraits.yaml', <<<'YAML'
items:
  - slug: 'portrait-01'
    label: 'بورتريه محدّث 1'
    image_path: '/media/ai-portraits/portrait-01.png'
    webp_path: '/media/ai-portraits/portrait-01.webp'
    sort_order: 1
YAML);

        $this->artisan('archive:sync', ['--path' => $tempDir])->assertSuccessful();

        expect($catalog->aiPortraits())->toHaveCount(1)
            ->and($catalog->aiPortraits()[0]->label)->toBe('بورتريه محدّث 1')
            ->and(DB::table('archive_gallery_items')->where('collection', 'artwork')->count())->toBe(77);

        // Malformed gallery YAML must fail without corrupting existing rows
        File::put($tempDir.'/artworks.yaml', "items:\n  - slug: 'INVALID SLUG'\n    label: 'bad'\n    image_path: 'relative.png'\n    webp_path: '/bad.png'\n    sort_order: 0\n");

        $this->artisan('archive:sync', ['--path' => $tempDir])->assertFailed();

        expect(DB::table('archive_gallery_items')->where('collection', 'artwork')->count())->toBe(77)
            ->and($catalog->aiPortraits())->toHaveCount(1);
    } finally {
        File::deleteDirectory($tempDir);
    }
});

it('renders GET /artworks with all 77 paintings, closed picture tags, lightbox markup, and Vite assets', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    expect(route('archive.artworks'))->toEndWith('/artworks');

    $response = $this->get('/artworks');
    $html = $response->getContent();

    $response
        ->assertOk()
        ->assertSee('الأعمال الفنية', false)
        ->assertSee('77 لوحة', false)
        ->assertSee('لوحة 1', false)
        ->assertSee('لوحة 77', false)
        ->assertSee('/media/artworks/artwork-01.webp', false)
        ->assertSee('/media/artworks/artwork-01.png', false)
        ->assertSee('/media/artworks/artwork-75.jpg', false)
        ->assertSee('type="image/jpeg"', false)
        ->assertSee('type="image/png"', false)
        ->assertSee('type="image/webp"', false)
        ->assertSee('/media/artworks/artwork-77.webp', false)
        ->assertSee('/media/artworks/artwork-77.png', false)
        ->assertSee('id="artwork-lightbox"', false)
        ->assertSee('id="artwork-close"', false)
        ->assertSee('id="artwork-prev"', false)
        ->assertSee('id="artwork-next"', false)
        ->assertSee('id="lightbox-img"', false)
        ->assertSee('id="lightbox-label"', false)
        ->assertSee('id="lightbox-counter"', false)
        ->assertSee('id="rotate-btn"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/artworks">', false)
        ->assertSee('class="dropdown-item active fw-bold" href="/artworks"', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('href="index.php"', false);

    $cardPictureCount = preg_match_all(
        '/<picture>\s*<source srcset="\/media\/artworks\/[^"]+\.webp" type="image\/webp">\s*<source srcset="\/media\/artworks\/[^"]+\.(?:png|jpg)" type="image\/(?:png|jpeg)">\s*<img src="\/media\/artworks\/[^"]+\.(?:png|jpg)" alt="لوحة \d+" class="artwork-img" loading="lazy">\s*<\/picture>/',
        (string) $html,
    );

    expect(substr_count((string) $html, 'class="artwork-card"'))->toBe(77)
        ->and($cardPictureCount)->toBe(77)
        ->and(substr_count((string) $html, '<picture>'))->toBe(substr_count((string) $html, '</picture>'))
        ->and((string) $html)->toMatch('/\/build\/assets\/artworks-[^"]+\.css/')
        ->and((string) $html)->toMatch('/\/build\/assets\/artworks-[^"]+\.js/');
});

it('renders GET /ai-portraits with all 21 portraits, WebP sources, closed picture tags, lightbox, and Vite assets', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    expect(route('archive.ai_portraits'))->toEndWith('/ai-portraits');

    $response = $this->get('/ai-portraits');
    $html = $response->getContent();

    $response
        ->assertOk()
        ->assertSee('تحوُّلات فنية بالذكاء الاصطناعي', false)
        ->assertSee('21 بورتريه', false)
        ->assertSee('بورتريه 1', false)
        ->assertSee('بورتريه 21', false)
        ->assertSee('/media/ai-portraits/portrait-01.webp', false)
        ->assertSee('/media/ai-portraits/portrait-01.png', false)
        ->assertSee('/media/ai-portraits/portrait-21.webp', false)
        ->assertSee('/media/ai-portraits/portrait-21.png', false)
        ->assertSee('id="artwork-lightbox"', false)
        ->assertSee('id="rotate-btn"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/ai-portraits">', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('AI-Refind Arts', false)
        ->assertDontSee('href="index.php"', false);

    $cardPictureCount = preg_match_all(
        '/<picture>\s*<source srcset="\/media\/ai-portraits\/portrait-\d{2}\.webp" type="image\/webp">\s*<source srcset="\/media\/ai-portraits\/portrait-\d{2}\.png" type="image\/png">\s*<img src="\/media\/ai-portraits\/portrait-\d{2}\.png" alt="بورتريه \d+" class="artwork-img" loading="lazy">\s*<\/picture>/',
        (string) $html,
    );

    expect(substr_count((string) $html, 'class="artwork-card"'))->toBe(21)
        ->and($cardPictureCount)->toBe(21)
        ->and(substr_count((string) $html, '<picture>'))->toBe(substr_count((string) $html, '</picture>'))
        ->and((string) $html)->toMatch('/\/build\/assets\/artworks-[^"]+\.css/')
        ->and((string) $html)->toMatch('/\/build\/assets\/artworks-[^"]+\.js/');
});

it('excludes ?view= query parameter from canonical links on gallery pages', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/artworks?view=mobile')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/artworks">', false);

    $this->get('/ai-portraits?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/ai-portraits">', false);
});
