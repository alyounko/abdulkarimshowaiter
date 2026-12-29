<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\ArchiveContentBundle;

interface ArchiveContentWriter
{
    public function upsertArchiveContent(ArchiveContentBundle $bundle): void;
}
