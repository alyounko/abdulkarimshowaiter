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

        $bundle = $this->reader->readProfileContent($resolvedDirectory);
        $interviews = $this->reader->readInterviews($resolvedDirectory);

        $this->writer->upsertProfileContent(
            $bundle->authorProfile,
            $bundle->privacyPolicy,
        );

        $interviewsSynced = 0;
        if ($interviews !== null) {
            $this->writer->syncInterviews($interviews);
            $interviewsSynced = count($interviews);
        }

        $this->cacheInvalidator->invalidate();

        return new ContentSyncReport(
            authorProfileSynced: true,
            privacyPolicySynced: true,
            sourceDirectory: $resolvedDirectory,
            interviewsSynced: $interviewsSynced,
        );
    }
}
