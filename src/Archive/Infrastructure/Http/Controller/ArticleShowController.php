<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;

final readonly class ArticleShowController
{
    public function __invoke(string $slug, ArchiveCatalog $catalog): View
    {
        $article = $catalog->articleBySlug($slug);

        abort_if($article === null, 404);

        return view('pages.article-show', [
            'article' => $article,
        ]);
    }
}
