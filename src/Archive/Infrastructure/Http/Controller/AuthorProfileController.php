<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;

final readonly class AuthorProfileController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $profile = $catalog->authorProfile();

        abort_if($profile === null, 404);

        return view('pages.about', [
            'profile' => $profile,
            'structuredData' => $structuredData->authorProfile($profile),
        ]);
    }
}
