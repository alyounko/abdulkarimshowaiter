<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Export;

enum SqlExportMode: string
{
    case Full = 'full';
    case ArchiveOnly = 'archive-only';
}
