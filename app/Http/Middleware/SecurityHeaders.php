<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    /**
     * @var array<string, string>
     */
    private const array HEADERS = [
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'SAMEORIGIN',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const array CSP_DIRECTIVES = [
        'default-src' => ["'self'"],
        'script-src' => ["'self'", "'unsafe-inline'", 'https://cdn.jsdelivr.net'],
        'worker-src' => ["'self'", 'blob:', 'https://cdn.jsdelivr.net'],
        'connect-src' => ["'self'", 'https://cdn.jsdelivr.net'],
        'style-src' => ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com', 'https://cdn.jsdelivr.net'],
        'font-src' => ["'self'", 'https://fonts.gstatic.com', 'https://cdn.jsdelivr.net', 'data:'],
        'img-src' => ["'self'", 'data:', 'https://img.youtube.com'],
        'frame-src' => ["'self'", 'https://www.youtube.com', 'https://www.youtube-nocookie.com'],
        'frame-ancestors' => ["'self'"],
        'object-src' => ["'self'"],
        'base-uri' => ["'self'"],
        'form-action' => ["'self'"],
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach (self::HEADERS as $name => $value) {
            $response->headers->set($name, $value);
        }

        $response->headers->set('Content-Security-Policy', $this->buildContentSecurityPolicy());

        return $response;
    }

    private function buildContentSecurityPolicy(): string
    {
        $directives = self::CSP_DIRECTIVES;
        $localViteOrigin = $this->resolveLocalViteHotOrigin();

        if ($localViteOrigin !== null) {
            $wsOrigin = preg_replace('/^http(s?):/', 'ws$1:', $localViteOrigin) ?? $localViteOrigin;
            $directives['script-src'][] = $localViteOrigin;
            $directives['style-src'][] = $localViteOrigin;
            $directives['font-src'][] = $localViteOrigin;
            $directives['img-src'][] = $localViteOrigin;
            $directives['connect-src'][] = $localViteOrigin;
            $directives['connect-src'][] = $wsOrigin;
        }

        $parts = [];

        foreach ($directives as $directive => $sources) {
            $parts[] = $directive.' '.implode(' ', $sources);
        }

        return implode('; ', $parts);
    }

    /**
     * Allow a loopback Vite dev server origin strictly during local hot-reload development
     * so `npm run dev` / `composer dev` never fails CSP on local `.test` domains.
     */
    private function resolveLocalViteHotOrigin(): ?string
    {
        if (! app()->environment('local')) {
            return null;
        }

        $hotFile = public_path('hot');
        if (! is_file($hotFile)) {
            return null;
        }

        $raw = trim((string) file_get_contents($hotFile));
        if ($raw === '') {
            return null;
        }

        $parsed = parse_url($raw);
        if (! is_array($parsed)) {
            return null;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $port = $parsed['port'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        if (! in_array($host, ['127.0.0.1', 'localhost', '[::1]', '::1'], true)) {
            return null;
        }

        $formattedHost = $host === '::1' ? '[::1]' : $host;

        return is_int($port)
            ? sprintf('%s://%s:%d', $scheme, $formattedHost, $port)
            : sprintf('%s://%s', $scheme, $formattedHost);
    }
}
