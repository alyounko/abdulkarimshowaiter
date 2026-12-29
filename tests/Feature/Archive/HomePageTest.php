<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Domain\Gallery\GalleryCollection;

it('renders the homepage at / with hero, scroll progress, about preview, live counters, canonical hubs, curated quotes, and writings feed', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $homePage = app(ArchiveCatalog::class)->homePage();
    expect($homePage->artworksCount)->toBe(77)
        ->and($homePage->writingsCount)->toBe(35)
        ->and($homePage->hubCards)->toHaveCount(3);

    expect(route('archive.home', [], false))->toBe('/');

    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('<body class="home-page">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/">', false)
        // Scroll progress bar & particles before navbar
        ->assertSee('id="scrollProgress"', false)
        ->assertSee('fa-feather-pointed scroll-pen-icon', false)
        ->assertSee('id="scrollParticles"', false)
        // Hero section
        ->assertSee('id="hero"', false)
        ->assertSee('class="hero-bg parallax-window"', false)
        ->assertSee('id="hero-panel"', false)
        ->assertSee('id="hero-close"', false)
        ->assertSee('id="heroTyping"', false)
        ->assertSee('class="typing-cursor"', false)
        ->assertSee('href="#about"', false)
        // About preview section (first 2 paragraphs only + portrait picture + /about link)
        ->assertSee('id="about"', false)
        ->assertSee('/media/archive/author-portrait.webp', false)
        ->assertSee('/media/archive/author-portrait.png', false)
        ->assertSee('جامعة تشارلس في عام ١٩٧٠', false)
        ->assertSee('حصل على البكالوريوس في الطب والجراحة بتاريخ ١٩٧٨/٦/٢٦', false)
        ->assertDontSee('عام 2005، انتقل إلى صنعاء والتحق بمستشفى الثورة العام', false)
        ->assertSee('href="/about"', false)
        // Stats counter section
        ->assertSee('class="stats-section py-5"', false)
        ->assertSee('data-target="40"', false)
        ->assertSee('data-target="10"', false)
        ->assertSee('data-target="500"', false)
        ->assertSee('data-target="77"', false)
        ->assertSee('لوحة فنية', false)
        // Hubs section with canonical routes & WebP+fallback media
        ->assertSee('class="hubs-section py-5 bg-light-pattern bg-lazy"', false)
        ->assertSee('data-bg="/media/theme/arabic-pattern.webp"', false)
        ->assertSee('href="/literature"', false)
        ->assertSee('href="/artworks"', false)
        ->assertSee('href="/ai-portraits"', false)
        ->assertSee('/media/publications/mahrajan-al-huruf-cover.webp', false)
        ->assertSee('/media/publications/mahrajan-al-huruf-cover.png', false)
        ->assertSee('/media/artworks/artwork-01.webp', false)
        ->assertSee('/media/artworks/artwork-01.png', false)
        ->assertSee('/media/ai-portraits/portrait-01.webp', false)
        ->assertSee('/media/ai-portraits/portrait-01.png', false)
        // Scroll-pinned parallax quote carousel fed from AuthorProfile
        ->assertSee('id="quotePinWrapper"', false)
        ->assertSee('id="quoteSection"', false)
        ->assertSee('id="quoteCarousel"', false)
        ->assertSee('id="quoteDots"', false)
        ->assertSee('id="quoteProgressBar"', false)
        ->assertSee('أنا لست أزعمُ، أنني إلاّ فتىً ولدتهُ أمٌّ، إسمها إبُّ الجميلة', false)
        ->assertSee('لغتنا العربية هي كائن حي، والحروف ما هي إلا رموز شخصيات وقاموس مشاعر وأحاسيس', false)
        ->assertSee('جوهر التفكير عندنا هو العاطفة، أو إن شئت فقل الحب، حب الشيء الذي نفكر فيه', false)
        // Writings feed container & load-more button
        ->assertSee('id="articles"', false)
        ->assertSee('id="totalItemsBadge"', false)
        ->assertSee('id="articles-container"', false)
        ->assertSee('id="loader"', false)
        ->assertSee('id="load-more-btn"', false)
        // No legacy page.php?slug= links or Livewire assets
        ->assertDontSee('page.php?slug=', false)
        ->assertDontSee('livewire', false)
        ->assertDontSee('wire:', false);

    $html = (string) $response->getContent();

    // Every <picture> tag is properly closed
    expect(substr_count($html, '<picture>'))->toBeGreaterThanOrEqual(5)
        ->and(substr_count($html, '<picture>'))->toBe(substr_count($html, '</picture>'));

    // Every referenced /media/ asset exists on disk (zero 404s)
    preg_match_all('#/media/[A-Za-z0-9/_-]+\.[a-z0-9]+#', $html, $mediaMatches);
    $referencedMedia = array_values(array_unique($mediaMatches[0]));
    expect($referencedMedia)->not->toBeEmpty();

    foreach ($referencedMedia as $mediaPath) {
        expect(is_file(public_path(ltrim($mediaPath, '/'))))
            ->toBeTrue("Expected homepage media file to exist on disk: {$mediaPath}");
    }

    // Vite-bundled homepage scripts are linked
    expect($html)
        ->toMatch('/\/build\/assets\/home-scroll-[^"]+\.js/')
        ->toMatch('/\/build\/assets\/home-[^"]+\.js/');
});

it('excludes ?view= query parameter from canonical link on the homepage', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/">', false);
});

it('computes the homepage artwork counter dynamically from live gallery records', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    DB::table('archive_gallery_items')
        ->where('collection', GalleryCollection::Artwork->value)
        ->whereIn('slug', ['artwork-76', 'artwork-77'])
        ->delete();

    app(ArchiveCacheInvalidator::class)->invalidate();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-target="75"', false);
});

it('serves GET / from CachedArchiveCatalog with zero database queries on warm cache until invalidated', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    // First request warms the cache
    $this->get('/')
        ->assertOk()
        ->assertSee('data-target="77"', false);

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        // Warm request should run zero SQL queries
        $this->get('/')
            ->assertOk()
            ->assertSee('data-target="77"', false);

        expect(DB::getQueryLog())->toBe([]);
    } finally {
        DB::disableQueryLog();
    }

    // Mutate DB directly — cached response remains unchanged until cache invalidation
    DB::table('archive_gallery_items')
        ->where('collection', GalleryCollection::Artwork->value)
        ->where('slug', 'artwork-77')
        ->delete();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-target="77"', false);

    app(ArchiveCacheInvalidator::class)->invalidate();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-target="76"', false);
});

it('renders the homepage gracefully with HTTP 200 before archive:sync runs', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('id="hero"', false)
        ->assertSee('href="/literature"', false)
        ->assertSee('href="/artworks"', false)
        ->assertSee('href="/ai-portraits"', false)
        ->assertSee('id="articles-container"', false);
});
