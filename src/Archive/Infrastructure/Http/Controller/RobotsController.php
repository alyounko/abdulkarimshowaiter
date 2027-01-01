<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Http\Response;

final readonly class RobotsController
{
    /**
     * Explicit allowlist for search and agentic AI crawlers so the public literary
     * archive is cleanly discoverable and citable across traditional and AI search.
     *
     * @var list<string>
     */
    private const array AI_CRAWLERS = [
        'OAI-SearchBot',
        'GPTBot',
        'ChatGPT-User',
        'ClaudeBot',
        'Claude-SearchBot',
        'PerplexityBot',
        'Google-Extended',
        'Applebot-Extended',
    ];

    public function __invoke(): Response
    {
        $rawUrl = config('app.url');
        $baseUrl = rtrim(is_string($rawUrl) && $rawUrl !== '' ? $rawUrl : 'http://localhost', '/');

        $lines = [
            '# Public Literary & Artistic Archive of Dr. Abdulkarim Al-Showaiter',
            '# LLM Archive Index: '.$baseUrl.'/llms.txt',
            '',
            'User-agent: *',
            'Allow: /',
            'Disallow: /api/',
            'Disallow: /cdn-cgi/',
            '',
        ];

        foreach (self::AI_CRAWLERS as $crawler) {
            $lines[] = 'User-agent: '.$crawler;
            $lines[] = 'Allow: /';
            $lines[] = 'Disallow: /api/';
            $lines[] = 'Disallow: /cdn-cgi/';
            $lines[] = '';
        }

        $lines[] = 'Sitemap: '.$baseUrl.'/sitemap.xml';
        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ])->setPublic()->setMaxAge(3600);
    }
}
