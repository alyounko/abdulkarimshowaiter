<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;

final readonly class HomeController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $home = $catalog->homePage();
        $initialWritings = $catalog->writingsPage(1, 12);

        return view('pages.home', [
            'home' => $home,
            'initialWritings' => $initialWritings,
            'structuredData' => $structuredData->homePage($home),
        ]);
    }
}
