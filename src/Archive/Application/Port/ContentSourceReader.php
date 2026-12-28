<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\ProfileContentBundle;

interface ContentSourceReader
{
    public function readProfileContent(string $directory): ProfileContentBundle;
}
