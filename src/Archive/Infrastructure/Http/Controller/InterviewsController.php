<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;

final readonly class InterviewsController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $interviews = $catalog->interviews();

        return view('pages.interviews', [
            'interviews' => $interviews,
            'structuredData' => $structuredData->interviews($interviews),
        ]);
    }
}
