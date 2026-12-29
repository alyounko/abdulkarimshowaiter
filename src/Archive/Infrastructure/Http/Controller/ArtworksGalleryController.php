<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final readonly class ArtworksGalleryController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $items = $catalog->artworks();

        return view('pages.artworks', [
            'items' => $items,
            'essays' => $catalog->editorialEssaysForHub(EditorialEssayHub::Artworks),
            'structuredData' => $structuredData->imageGallery(
                name: 'الأعمال الفنية',
                description: 'معرض لوحات فنية تشكيلية من إبداع الطبيب الشاعر الفنان د. عبد الكريم الشويطر.',
                path: '/artworks',
                items: $items,
            ),
        ]);
    }
}
