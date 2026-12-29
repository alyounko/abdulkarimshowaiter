<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Console;

use Illuminate\Console\Command;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\ImportLegacyProse;

final class ArchiveImportLegacyCommand extends Command
{
    protected $signature = 'archive:import-legacy
        {--source= : Path to the legacy WordPress SQLite database}
        {--media-source= : Optional path to the legacy media root containing 2025/02/ uploads}
        {--output= : Output directory for normalized versioned content files}';

    protected $description = 'Import and DOM-clean the legacy WordPress archive (prose, publications, galleries, interviews) into versioned content files and sync into the database.';

    public function handle(ImportLegacyProse $importer): int
    {
        $sourceOption = $this->option('source');
        $mediaSourceOption = $this->option('media-source');
        $outputOption = $this->option('output');

        $source = is_string($sourceOption) && trim($sourceOption) !== '' ? $sourceOption : null;
        $mediaSource = is_string($mediaSourceOption) && trim($mediaSourceOption) !== '' ? $mediaSourceOption : null;
        $output = is_string($outputOption) && trim($outputOption) !== '' ? $outputOption : null;

        try {
            $report = $importer->import($source, $output, $mediaSource);
        } catch (ContentSourceException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Imported %d Publications, %d Articles, %d Editorial Essays, %d Poetry Letters, %d Artworks, %d AI Portraits, %d Interviews, Author Profile, and Privacy Policy from %s into %s and synced cleanly.',
            $report->publicationsImported,
            $report->articlesImported,
            $report->editorialEssaysImported,
            $report->poetryLettersImported,
            $report->syncReport->artworksSynced,
            $report->syncReport->aiPortraitsSynced,
            $report->syncReport->interviewsSynced,
            $report->sourceSqlitePath,
            $report->outputDirectory,
        ));

        return self::SUCCESS;
    }
}
