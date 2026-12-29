<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;

final readonly class EditorialEssayController
{
    public function __invoke(string $slug, ArchiveCatalog $catalog): View
    {
        $essay = $catalog->editorialEssayBySlug($slug);

        abort_if($essay === null, 404);

        return view('pages.essay', [
            'essay' => $essay,
        ]);
    }
}
