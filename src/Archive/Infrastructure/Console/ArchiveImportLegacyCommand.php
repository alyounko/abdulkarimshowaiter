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
        {--output= : Output directory for normalized versioned content files}';

    protected $description = 'Import and DOM-clean legacy prose (Articles, Editorial Essays, Poetry Letters, Privacy Policy) from database.sqlite and sync into the database.';

    public function handle(ImportLegacyProse $importer): int
    {
        $sourceOption = $this->option('source');
        $outputOption = $this->option('output');

        $source = is_string($sourceOption) && trim($sourceOption) !== '' ? $sourceOption : null;
        $output = is_string($outputOption) && trim($outputOption) !== '' ? $outputOption : null;

        try {
            $report = $importer->import($source, $output);
        } catch (ContentSourceException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            'Imported %d Articles, %d Editorial Essays, %d Poetry Letters, and Privacy Policy from %s into %s and synced cleanly.',
            $report->articlesImported,
            $report->editorialEssaysImported,
            $report->poetryLettersImported,
            $report->sourceSqlitePath,
            $report->outputDirectory,
        ));

        return self::SUCCESS;
    }
}
