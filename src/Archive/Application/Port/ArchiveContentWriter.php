<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\ArchiveContentBundle;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;
use Src\Archive\Domain\Interview\Interview;

interface ArchiveContentWriter
{
    public function upsertArchiveContent(ArchiveContentBundle $bundle): void;

    /**
     * @param  list<GalleryItem>  $items
     */
    public function replaceGalleryCollection(GalleryCollection $collection, array $items): void;

    /**
     * @param  list<Interview>  $interviews
     */
    public function syncInterviews(array $interviews): void;
}
