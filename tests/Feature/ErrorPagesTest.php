<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

it('renders a custom Arabic RTL 404 error page with navigation back to home', function (): void {
    $response = $this->get('/this-page-does-not-exist-at-all');

    $response
        ->assertNotFound()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('404', false)
        ->assertSee('الصفحة غير موجودة', false)
        ->assertSee('href="/"', false)
        ->assertSee('العودة إلى الصفحة الرئيسية', false)
        ->assertSee('د. عبد الكريم الشويطر', false);
});

it('renders a custom Arabic RTL 429 error page with calm retry guidance and home link', function (): void {
    Route::middleware('web')->get('/_test/rate-limited', static function (): never {
        throw new TooManyRequestsHttpException(60);
    });

    $response = $this->get('/_test/rate-limited');

    $response
        ->assertStatus(429)
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('429', false)
        ->assertSee('تجاوزت الحد المسموح من المحاولات', false)
        ->assertSee('يرجى الانتظار قليلاً ثم المحاولة مرة أخرى', false)
        ->assertSee('href="/"', false)
        ->assertSee('العودة إلى الصفحة الرئيسية', false);
});

it('renders a standalone Arabic RTL 500 error page when an unhandled exception occurs', function (): void {
    config(['app.debug' => false]);

    Route::middleware('web')->get('/_test/server-error', static function (): never {
        throw new RuntimeException('Simulated internal failure');
    });

    $response = $this->get('/_test/server-error');

    $response
        ->assertStatus(500)
        ->assertSee('<!DOCTYPE html>', false)
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('500', false)
        ->assertSee('عذراً، حدث خطأ غير متوقع', false)
        ->assertSee('href="/"', false)
        ->assertSee('العودة إلى الصفحة الرئيسية', false)
        ->assertSee('Amiri', false)
        ->assertSee('Tajawal', false)
        ->assertSee('#5c4033', false)
        ->assertSee('#c19b6c', false)
        ->assertDontSee('/build/assets/', false);
});

it('renders the 500 error page even when the Vite manifest is missing', function (): void {
    config(['app.debug' => false]);
    Vite::useBuildDirectory('non-existent-build-dir');

    Route::middleware('web')->get('/_test/server-error-no-vite', static function (): never {
        throw new RuntimeException('Simulated failure without Vite manifest');
    });

    $response = $this->get('/_test/server-error-no-vite');

    $response
        ->assertStatus(500)
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('عذراً، حدث خطأ غير متوقع', false)
        ->assertSee('href="/"', false);
});
