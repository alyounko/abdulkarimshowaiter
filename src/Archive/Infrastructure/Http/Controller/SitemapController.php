<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Http\Response;
use Src\Archive\Application\ArchiveCatalog;

final readonly class SitemapController
{
    public function __invoke(ArchiveCatalog $catalog): Response
    {
        $rawUrl = config('app.url');
        $baseUrl = rtrim(is_string($rawUrl) && $rawUrl !== '' ? $rawUrl : 'http://localhost', '/');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('seo.sitemap', [
            'baseUrl' => $baseUrl,
            'entries' => $catalog->sitemapEntries(),
        ])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ])->setPublic()->setMaxAge(3600);
    }
}
