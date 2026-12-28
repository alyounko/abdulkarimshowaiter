<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

interface ArchiveCacheInvalidator
{
    public function invalidate(): void;
}
