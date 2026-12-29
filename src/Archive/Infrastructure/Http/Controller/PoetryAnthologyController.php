<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final readonly class PoetryAnthologyController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        return view('pages.poems.index', [
            'letters' => $catalog->poetryLetters(),
            'essays' => $catalog->editorialEssaysForHub(EditorialEssayHub::Poems),
            'structuredData' => $structuredData->poetryAnthology(),
        ]);
    }
}
