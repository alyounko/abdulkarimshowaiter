<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;

final readonly class ProfileContentBundle
{
    public function __construct(
        public AuthorProfile $authorProfile,
        public PrivacyPolicy $privacyPolicy,
    ) {}
}
