<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Infrastructure\Http\PublicationPdfFileResolver;

final readonly class PublicationReaderController
{
    public function __invoke(
        string $slug,
        ArchiveCatalog $catalog,
        PublicationPdfFileResolver $pdfFiles,
        StructuredDataBuilder $structuredData,
    ): View {
        $publication = $catalog->publicationBySlug($slug);
        if ($publication === null || $pdfFiles->resolveExistingPath($publication) === null) {
            abort(404);
        }

        return view('pages.publication-reader', [
            'publication' => $publication,
            'structuredData' => $structuredData->publicationReader($publication),
        ]);
    }
}
