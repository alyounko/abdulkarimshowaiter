<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Src\Archive\Infrastructure\Export\MariaDbSqlExporter;
use Src\Archive\Infrastructure\Export\SqlExportMode;

final class ArchiveExportSqlCommand extends Command
{
    protected $signature = 'archive:export-sql
        {--output= : Destination SQL file path (defaults to storage/app/exports/archive-{mode}.sql; use "-" for stdout)}
        {--mode=archive-only : Export mode: "archive-only" (safe post-launch updates) or "full" (initial cutover schema + archive data)}';

    protected $description = 'Export MariaDB 10.6 / phpMyAdmin compatible SQL (InnoDB, utf8mb4_unicode_ci) without mysqldump.';

    public function handle(MariaDbSqlExporter $exporter): int
    {
        $modeOption = $this->option('mode');
        $rawMode = is_string($modeOption) ? trim($modeOption) : '';
        $mode = SqlExportMode::tryFrom($rawMode);

        if ($mode === null) {
            $this->components->error(sprintf(
                'Invalid --mode "%s". Allowed values are "archive-only" (default) and "full".',
                $rawMode,
            ));

            return self::FAILURE;
        }

        $result = $exporter->export($mode);

        $outputOption = $this->option('output');
        $rawOutput = is_string($outputOption) ? trim($outputOption) : '';

        if ($rawOutput === '-') {
            $this->output->write($result->sql);

            return self::SUCCESS;
        }

        $destinationPath = $rawOutput !== ''
            ? $rawOutput
            : storage_path(sprintf('app/exports/archive-%s.sql', $mode->value));

        File::ensureDirectoryExists(dirname($destinationPath));
        File::put($destinationPath, $result->sql);

        $this->components->info(sprintf(
            'Exported MariaDB 10.6 SQL (%s mode, %d archive rows, %s bytes) to %s.',
            $result->mode->value,
            $result->totalRows,
            number_format($result->bytes),
            $destinationPath,
        ));

        return self::SUCCESS;
    }
}
