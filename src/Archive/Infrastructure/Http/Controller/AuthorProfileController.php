<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;

final readonly class AuthorProfileController
{
    public function __invoke(ArchiveCatalog $catalog): View
    {
        $profile = $catalog->authorProfile();

        abort_if($profile === null, 404);

        return view('pages.about', [
            'profile' => $profile,
        ]);
    }
}
