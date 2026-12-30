<?php

declare(strict_types=1);

it('renders the Author Profile page at /about with visual parity and no WordPress chrome', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/about');

    $response
        ->assertOk()
        ->assertSee('نبذة عن الدكتور', false)
        ->assertSee('السيرة الذاتية للدكتور عبد الكريم الشويطر', false)
        ->assertSee('د. عبد الكريم عبد الله الشويطر', false)
        ->assertSee('١٩٥٠/٧/٢٤', false)
        ->assertSee('متزوج وأب لأربعة أبناء وثلاث بنات', false)
        ->assertSee('جامعة تشارلس في عام ١٩٧٠', false)
        ->assertSee('الصحة المدرسية بصنعاء في تاريخ ١٩٧٨/١٠/٣١', false)
        ->assertSee('مديراً عاماً للشُّؤون الصحية بتاريخ ١٩٨١/٨/١٣', false)
        ->assertSee('عام 2005، انتقل إلى صنعاء والتحق بمستشفى الثورة العام', false)
        ->assertSee('/media/archive/author-portrait.webp', false)
        ->assertSee('/media/archive/author-portrait.png', false)
        ->assertSee('class="about-photo shadow-lg"', false)
        ->assertSee('<link rel="canonical" href="http://localhost/about">', false)
        ->assertSee('class="nav-link active fw-bold" href="/about"', false)
        ->assertDontSee('class="nav-link active fw-bold" href="/"', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('href="index.php"', false)
        ->assertDontSee('<!-- wp:', false)
        ->assertDontSee('wp-block', false)
        ->assertDontSee('facebook.com', false)
        ->assertDontSee('TAMIM.ALSHOWAITER', false)
        ->assertDontSee('Facbook', false);

    // Ensure Vite-built about stylesheet is linked
    expect($response->getContent())->toMatch('/\/build\/assets\/about-[^"]+\.css/');
});

it('excludes ?view= query parameter from canonical link on /about', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/about?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/about">', false);
});

it('returns 404 cleanly on /about when Author Profile has not been synced', function (): void {
    $this->get('/about')->assertNotFound();
});
