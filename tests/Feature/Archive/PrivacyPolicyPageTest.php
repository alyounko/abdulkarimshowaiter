<?php

declare(strict_types=1);

it('renders the Privacy Policy page at /privacy with clean prose and visual parity', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/privacy');

    $response
        ->assertOk()
        ->assertSee('سياسة الخصوصية', false)
        ->assertSee('نحن نحمي معلوماتك الشخصية', false)
        ->assertSee('إليك كيف نجمع البيانات، نستخدمها، ونحافظ عليها بأمان.', false)
        ->assertSee('<strong>مقدمة</strong>', false)
        ->assertSee('المعلومات التي نجمعها', false)
        ->assertSee('كيفية استخدام المعلومات', false)
        ->assertSee('حماية المعلومات', false)
        ->assertSee('مشاركة المعلومات مع أطراف ثالثة', false)
        ->assertSee('ملفات تعريف الارتباط (Cookies)', false)
        ->assertSee('حقوقك في الخصوصية', false)
        ->assertSee('التغييرات في سياسة الخصوصية', false)
        ->assertSee('mohammednajibalkainae@gmail.com', false)
        ->assertSee('3/2025', false)
        ->assertSee('<link rel="canonical" href="http://localhost/privacy">', false)
        ->assertSee('class="dropdown-item active fw-bold" href="/privacy"', false)
        ->assertDontSee('class="nav-link active" href="/"', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('href="index.php"', false)
        ->assertDontSee('<!-- wp:', false)
        ->assertDontSee('<!-- /wp:', false)
        ->assertDontSee('wp:block', false);

    $html = (string) $response->getContent();
    expect($html)
        ->toMatch('/\/build\/assets\/privacy-[^"]+\.css/')
        ->toMatch('/\/build\/assets\/privacy-[^"]+\.js/');
});

it('returns 404 cleanly on /privacy when Privacy Policy has not been synced', function (): void {
    $this->get('/privacy')->assertNotFound();
});
