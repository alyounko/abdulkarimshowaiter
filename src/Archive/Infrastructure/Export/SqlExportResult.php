<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Export;

final readonly class SqlExportResult
{
    /**
     * @param  array<string, int>  $tableRowCounts
     */
    public function __construct(
        public SqlExportMode $mode,
        public string $sql,
        public array $tableRowCounts,
        public int $totalRows,
        public int $bytes,
    ) {}
}
