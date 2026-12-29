<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Contracts\View\View;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Seo\StructuredDataBuilder;

final readonly class PoetryLetterController
{
    public function __invoke(string $letter, ArchiveCatalog $catalog, StructuredDataBuilder $structuredData): View
    {
        $poetryLetter = $catalog->poetryLetterBySlug($letter);

        abort_if($poetryLetter === null, 404);

        return view('pages.poems.show', [
            'letter' => $poetryLetter,
            'structuredData' => $structuredData->poetryLetter($poetryLetter),
        ]);
    }
}
