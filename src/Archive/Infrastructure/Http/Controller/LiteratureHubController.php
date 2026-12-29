<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final readonly class LiteratureHubController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $sections = [
            [
                'title' => 'المقالات',
                'path' => '/articles',
                'webp' => '/media/hubs/articles.webp',
                'jpg' => '/media/hubs/articles.jpg',
                'description' => 'مجموعة من المقالات من قلم د. عبد الكريم الشويطر',
            ],
            [
                'title' => 'الدواوين',
                'path' => '/diwans',
                'webp' => '/media/hubs/diwans.webp',
                'jpg' => '/media/hubs/diwans.jpg',
                'description' => 'مجموعة من الدواوين من قلم د. عبد الكريم الشويطر',
            ],
            [
                'title' => 'الكتب',
                'path' => '/books',
                'webp' => '/media/hubs/books.webp',
                'jpg' => '/media/hubs/books.jpg',
                'description' => 'مؤلفات الدكتور عبدالكريم الشويطر',
            ],
            [
                'title' => 'مختاراتي',
                'path' => '/poems',
                'webp' => '/media/hubs/poems.webp',
                'jpg' => '/media/hubs/poems.jpg',
                'description' => 'مختارات من الشعر العربي',
            ],
        ];

        return view('pages.literature', [
            'sections' => $sections,
            'essays' => $catalog->editorialEssaysForHub(EditorialEssayHub::Literature),
            'structuredData' => $structuredData->literatureHub(),
        ]);
    }
}
