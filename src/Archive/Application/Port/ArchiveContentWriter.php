<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;
use Src\Archive\Domain\Publication\Publication;

interface ArchiveContentWriter
{
    public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void;

    /**
     * @param  list<Publication>  $publications
     */
    public function upsertPublications(array $publications): void;

    /**
     * @param  list<GalleryItem>  $items
     */
    public function replaceGalleryCollection(GalleryCollection $collection, array $items): void;

    /**
     * @param  list<Interview>  $interviews
     */
    public function syncInterviews(array $interviews): void;
}
