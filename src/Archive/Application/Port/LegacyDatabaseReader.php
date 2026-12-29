<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\Import\LegacyProseDataset;

interface LegacyDatabaseReader
{
    public function readProseDataset(string $sqlitePath): LegacyProseDataset;
}
