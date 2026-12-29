<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;

final readonly class EditorialEssayController
{
    public function __invoke(string $slug, ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $essay = $catalog->editorialEssayBySlug($slug);

        abort_if($essay === null, 404);

        return view('pages.essay', [
            'essay' => $essay,
            'structuredData' => $structuredData->editorialEssay($essay),
        ]);
    }
}
