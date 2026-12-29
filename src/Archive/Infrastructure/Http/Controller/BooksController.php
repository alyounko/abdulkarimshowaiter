<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Domain\Publication\PublicationType;

final readonly class BooksController
{
    public function __invoke(ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $books = $catalog->books();

        return view('pages.books', [
            'books' => $books,
            'structuredData' => $structuredData->publicationCollection(PublicationType::Book, $books),
        ]);
    }
}
