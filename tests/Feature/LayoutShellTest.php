<?php

declare(strict_types=1);

it('renders the Arabic RTL layout shell with Bootstrap RTL, typography, and Vite assets without Livewire', function (): void {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('<!DOCTYPE html>', false)
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap', false)
        ->assertSee('bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css', false)
        ->assertSee('@fortawesome/fontawesome-free@6.4.0/css/all.min.css', false)
        ->assertSee('/favicon.svg', false)
        ->assertSee('/build/assets/', false)
        ->assertDontSee('livewire', false)
        ->assertDontSee('wire:', false);
});

it('renders the navbar with canonical archive and inquiry routes', function (): void {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('د. عبد الكريم الشويطر', false)
        ->assertSee('href="/"', false)
        ->assertSee('href="/about"', false)
        ->assertSee('href="/literature"', false)
        ->assertSee('href="/artworks"', false)
        ->assertSee('href="/ai-portraits"', false)
        ->assertSee('href="/interviews"', false)
        ->assertSee('href="/contact"', false)
        ->assertSee('href="/privacy"', false)
        ->assertSee('id="globalSearchInput"', false)
        ->assertSee('<script type="speculationrules">', false);

    // AI Portraits is a subpage linked from the homepage showcase, not a top-level navbar link
    preg_match('/<nav\b[^>]*>[\s\S]*?<\/nav>/', (string) $response->getContent(), $navMatch);
    expect($navMatch[0] ?? '')->not->toContain('href="/ai-portraits"');
});

it('renders the footer and view-switcher controls', function (): void {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertSee('جميع الحقوق محفوظة.', false)
        ->assertSee('/media/theme/logo.webp', false)
        ->assertSee('/media/theme/logo.png', false)
        ->assertSee('id="viewFab"', false)
        ->assertSee('id="viewPanel"', false)
        ->assertSee('data-view="mobile"', false)
        ->assertSee('data-view="desktop"', false)
        ->assertSee('عرض الهاتف', false)
        ->assertSee('عرض سطح المكتب', false);
});

it('configures MariaDB and MySQL connections for InnoDB utf8mb4 strict portability', function (): void {
    foreach (['mariadb', 'mysql'] as $connection) {
        expect(config("database.connections.{$connection}.engine"))->toBe('InnoDB');
        expect(config("database.connections.{$connection}.charset"))->toBe('utf8mb4');
        expect(config("database.connections.{$connection}.collation"))->toBe('utf8mb4_unicode_ci');
        expect(config("database.connections.{$connection}.strict"))->toBeTrue();
    }
});
