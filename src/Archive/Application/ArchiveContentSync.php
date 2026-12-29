<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Application\Port\ContentSourceReader;

final readonly class ArchiveContentSync
{
    public function __construct(
        private ContentSourceReader $reader,
        private ArchiveContentWriter $writer,
        private ArchiveCacheInvalidator $cacheInvalidator,
        private string $defaultContentDirectory,
    ) {}

    public function sync(?string $directory = null): ContentSyncReport
    {
        $resolvedDirectory = $directory !== null && trim($directory) !== ''
            ? $directory
            : $this->defaultContentDirectory;

        $bundle = $this->reader->readArchiveContent($resolvedDirectory);

        $this->writer->upsertArchiveContent($bundle);

        $this->cacheInvalidator->invalidate();

        return new ContentSyncReport(
            authorProfileSynced: true,
            privacyPolicySynced: true,
            sourceDirectory: $resolvedDirectory,
            articlesSynced: $bundle->articles !== null ? count($bundle->articles) : 0,
            editorialEssaysSynced: $bundle->editorialEssays !== null ? count($bundle->editorialEssays) : 0,
            poetryLettersSynced: $bundle->poetryLetters !== null ? count($bundle->poetryLetters) : 0,
        );
    }
}
