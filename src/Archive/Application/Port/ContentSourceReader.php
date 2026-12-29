<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\ArchiveContentBundle;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;

interface ContentSourceReader
{
    public function readArchiveContent(string $directory): ArchiveContentBundle;

    /**
     * @return list<GalleryItem>|null
     */
    public function readGalleryItems(string $directory, GalleryCollection $collection): ?array;
}
