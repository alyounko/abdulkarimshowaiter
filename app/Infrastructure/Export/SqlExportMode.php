<?php

declare(strict_types=1);

namespace App\Infrastructure\Export;

enum SqlExportMode: string
{
    case Full = 'full';
    case ArchiveOnly = 'archive-only';
}
