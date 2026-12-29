<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;

final readonly class HomeController
{
    public function __invoke(ArchiveCatalog $catalog): View
    {
        return view('pages.home', [
            'home' => $catalog->homePage(),
        ]);
    }
}
