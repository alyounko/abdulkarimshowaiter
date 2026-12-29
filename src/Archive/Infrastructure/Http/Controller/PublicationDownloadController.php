<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Infrastructure\Http\PublicationPdfFileResolver;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final readonly class PublicationDownloadController
{
    public function __invoke(
        string $slug,
        ArchiveCatalog $catalog,
        PublicationPdfFileResolver $pdfFiles,
    ): BinaryFileResponse {
        $publication = $catalog->publicationBySlug($slug);
        if ($publication === null) {
            abort(404);
        }

        $filePath = $pdfFiles->resolveExistingPath($publication);
        if ($filePath === null) {
            abort(404);
        }

        $fileSize = filesize($filePath);
        if ($fileSize === false) {
            abort(404);
        }

        $contentDisposition = sprintf(
            'attachment; filename="%s"; filename*=UTF-8\'\'%s',
            $publication->asciiDownloadFilename(),
            rawurlencode($publication->downloadFilename()),
        );

        return new BinaryFileResponse(
            file: $filePath,
            status: 200,
            headers: [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $contentDisposition,
                'Content-Length' => (string) $fileSize,
                'Cache-Control' => 'no-cache',
            ],
            public: false,
        );
    }
}
