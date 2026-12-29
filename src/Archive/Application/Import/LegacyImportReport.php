<?php

declare(strict_types=1);

namespace Src\Archive\Application\Import;

use Src\Archive\Application\ContentSyncReport;

final readonly class LegacyImportReport
{
    public function __construct(
        public string $sourceSqlitePath,
        public string $outputDirectory,
        public int $articlesImported,
        public int $editorialEssaysImported,
        public int $poetryLettersImported,
        public int $publicationsImported,
        public bool $privacyPolicyImported,
        public ContentSyncReport $syncReport,
    ) {}
}
