<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Application\ProfileContentBundle;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\Publication\Publication;

interface ContentSourceReader
{
    public function readProfileContent(string $directory): ProfileContentBundle;

    /**
     * Returns null when the directory does not contain a publications source file.
     *
     * @return list<Publication>|null
     */
    public function readPublications(string $directory): ?array;

    /**
     * @return list<GalleryItem>|null
     */
    public function readGalleryItems(string $directory, GalleryCollection $collection): ?array;

    /**
     * @return list<Interview>|null Returns null when interviews.yaml is not present in the source directory.
     */
    public function readInterviews(string $directory): ?array;
}
