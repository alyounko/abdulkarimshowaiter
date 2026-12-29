<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\Import\LegacyProseDataset;
use Src\Archive\Domain\Publication\Publication;

interface LegacyDatabaseReader
{
    public function readProseDataset(string $sqlitePath): LegacyProseDataset;

    /**
     * @return list<Publication>
     */
    public function readPublications(string $sqlitePath, ?string $mediaSourceRoot = null): array;
}
