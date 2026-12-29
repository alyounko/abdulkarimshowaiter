<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\ProfileContentBundle;
use Src\Archive\Domain\Interview\Interview;

interface ContentSourceReader
{
    public function readProfileContent(string $directory): ProfileContentBundle;

    /**
     * @return list<Interview>|null Returns null when interviews.yaml is not present in the source directory.
     */
    public function readInterviews(string $directory): ?array;
}
