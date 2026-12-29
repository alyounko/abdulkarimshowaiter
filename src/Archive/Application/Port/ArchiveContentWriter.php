<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;

interface ArchiveContentWriter
{
    public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void;

    /**
     * @param  list<Interview>  $interviews
     */
    public function syncInterviews(array $interviews): void;
}
