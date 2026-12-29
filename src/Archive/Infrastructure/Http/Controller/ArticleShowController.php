<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;

final readonly class ArticleShowController
{
    public function __invoke(string $slug, ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $article = $catalog->articleBySlug($slug);

        abort_if($article === null, 404);

        return view('pages.article-show', [
            'article' => $article,
            'structuredData' => $structuredData->article($article),
        ]);
    }
}
