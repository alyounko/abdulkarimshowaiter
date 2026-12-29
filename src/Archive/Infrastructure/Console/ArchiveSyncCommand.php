<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Console;

use Illuminate\Console\Command;
use Src\Archive\Application\ArchiveContentSync;
use Src\Archive\Application\Exception\ContentSourceException;

final class ArchiveSyncCommand extends Command
{
    protected $signature = 'archive:sync {--path= : Optional path to the versioned content directory}';

    protected $description = 'Sync versioned structured Archive content into the database and invalidate cached reads.';

    public function handle(ArchiveContentSync $contentSync): int
    {
        $pathOption = $this->option('path');
        $directory = is_string($pathOption) && trim($pathOption) !== '' ? $pathOption : null;

        try {
            $report = $contentSync->sync($directory);
        } catch (ContentSourceException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Synced Author Profile, Privacy Policy, %d Articles, %d Editorial Essays, %d Poetry Letters, %d Publications, %d Artworks, %d AI Portraits, and %d Interviews from %s and invalidated archive cache.',
            $report->articlesSynced,
            $report->editorialEssaysSynced,
            $report->poetryLettersSynced,
            $report->publicationsSynced,
            $report->artworksSynced,
            $report->aiPortraitsSynced,
            $report->interviewsSynced,
            $report->sourceDirectory,
        ));

        return self::SUCCESS;
    }
}
