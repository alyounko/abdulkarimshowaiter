<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Http\Response;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\LlmsDocumentBuilder;

final readonly class LlmsFullTxtController
{
    public function __invoke(ArchiveCatalog $catalog): Response
    {
        $rawUrl = config('app.url');
        $baseUrl = rtrim(is_string($rawUrl) && $rawUrl !== '' ? $rawUrl : 'http://localhost', '/');

        $content = (new LlmsDocumentBuilder($baseUrl))->buildFull($catalog);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ])->setPublic()->setMaxAge(3600);
    }
}
