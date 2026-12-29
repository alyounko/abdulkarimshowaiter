<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\Redirect\LegacyRedirectMap;

interface LegacyRedirectMapReader
{
    public function read(): LegacyRedirectMap;
}
