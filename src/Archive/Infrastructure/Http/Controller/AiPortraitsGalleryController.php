<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;

final readonly class AiPortraitsGalleryController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $items = $catalog->aiPortraits();

        return view('pages.ai-portraits', [
            'items' => $items,
            'structuredData' => $structuredData->imageGallery(
                name: 'تحوُّلات فنية بالذكاء الاصطناعي',
                description: 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور عبد الكريم الشويطر وإمكانيات الذكاء الاصطناعي.',
                path: '/ai-portraits',
                items: $items,
            ),
        ]);
    }
}
