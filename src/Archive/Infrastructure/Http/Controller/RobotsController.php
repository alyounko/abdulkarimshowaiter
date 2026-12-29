<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Http\Response;

final readonly class RobotsController
{
    public function __invoke(): Response
    {
        $rawUrl = config('app.url');
        $baseUrl = rtrim(is_string($rawUrl) && $rawUrl !== '' ? $rawUrl : 'http://localhost', '/');

        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /api/',
            'Sitemap: '.$baseUrl.'/sitemap.xml',
            '',
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ])->setPublic()->setMaxAge(3600);
    }
}
