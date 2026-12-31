<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

it('attaches baseline security headers to public web responses', function (): void {
    $response = $this->get('/');

    $response
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

it('sets a Content-Security-Policy safe for the same-origin PDF reader and YouTube embeds', function (): void {
    $response = $this->get('/');

    $response->assertOk();

    $csp = $response->headers->get('Content-Security-Policy');
    expect($csp)->toBeString()->not->toBeEmpty();

    $directives = collect(explode(';', (string) $csp))
        ->map(static fn (string $part): string => trim($part))
        ->filter()
        ->values()
        ->all();

    expect($directives)->toContain(
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        "worker-src 'self' blob: https://cdn.jsdelivr.net",
        "connect-src 'self' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net",
        "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net data:",
        "img-src 'self' data: https://img.youtube.com",
        "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com",
        "frame-ancestors 'self'",
        "object-src 'self'",
        "base-uri 'self'",
        "form-action 'self'",
    );
});

it('applies security headers across non-HTML web responses such as PDF stream endpoints', function (): void {
    Route::middleware('web')->get('/_test/pdf-inline', static function () {
        return response('%PDF-1.4', 200, ['Content-Type' => 'application/pdf']);
    });

    $response = $this->get('/_test/pdf-inline');

    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

    expect((string) $response->headers->get('Content-Security-Policy'))
        ->toContain("frame-ancestors 'self'")
        ->toContain("object-src 'self'");
});

it('allows the loopback Vite dev server origin in CSP only during local hot-reload development', function (): void {
    $hotFile = public_path('hot');
    $previousHot = is_file($hotFile) ? (string) file_get_contents($hotFile) : null;
    $previousEnv = $this->app['env'];

    try {
        file_put_contents($hotFile, "http://127.0.0.1:5173\n");

        // In local environment with a loopback public/hot, CSP permits Vite dev CSS/JS/HMR.
        $this->app['env'] = 'local';
        $localCsp = (string) $this->get('/')->assertOk()->headers->get('Content-Security-Policy');
        expect($localCsp)
            ->toContain("style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net http://127.0.0.1:5173")
            ->toContain("script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net http://127.0.0.1:5173")
            ->toContain("connect-src 'self' https://cdn.jsdelivr.net http://127.0.0.1:5173 ws://127.0.0.1:5173");

        // In production, even if a stray public/hot exists, CSP never relaxes.
        $this->app['env'] = 'production';
        $prodCsp = (string) $this->get('/')->assertOk()->headers->get('Content-Security-Policy');
        expect($prodCsp)->not->toContain('127.0.0.1:5173');

        // Even in local, a non-loopback origin in public/hot is rejected.
        $this->app['env'] = 'local';
        file_put_contents($hotFile, "https://evil.example\n");
        $evilCsp = (string) $this->get('/')->assertOk()->headers->get('Content-Security-Policy');
        expect($evilCsp)->not->toContain('evil.example');
    } finally {
        $this->app['env'] = $previousEnv;
        if ($previousHot !== null) {
            file_put_contents($hotFile, $previousHot);
        } elseif (is_file($hotFile)) {
            unlink($hotFile);
        }
    }
});
