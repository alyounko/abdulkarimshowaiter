<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;
use Src\Archive\Domain\Publication\Publication;

interface ArchiveContentWriter
{
    public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void;

    /**
     * @param  list<Publication>  $publications
     */
    public function upsertPublications(array $publications): void;
}
