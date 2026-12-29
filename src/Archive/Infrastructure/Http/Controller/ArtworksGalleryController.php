<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final readonly class ArtworksGalleryController
{
    public function __invoke(ArchiveCatalog $catalog): View
    {
        return view('pages.artworks', [
            'items' => $catalog->artworks(),
            'essays' => $catalog->editorialEssaysForHub(EditorialEssayHub::Artworks),
        ]);
    }
}
