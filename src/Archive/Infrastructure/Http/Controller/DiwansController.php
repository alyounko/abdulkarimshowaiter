<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Publication\PublicationType;

final readonly class DiwansController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $diwans = $catalog->diwans();

        return view('pages.diwans', [
            'diwans' => $diwans,
            'essays' => $catalog->editorialEssaysForHub(EditorialEssayHub::Diwans),
            'structuredData' => $structuredData->publicationCollection(PublicationType::Diwan, $diwans),
        ]);
    }
}
