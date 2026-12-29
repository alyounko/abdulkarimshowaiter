<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\Article\Article;
use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\EditorialEssay\EditorialEssay;
use Src\Archive\Domain\Poetry\PoetryLetter;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;

final readonly class ArchiveContentBundle
{
    /**
     * @param  list<Article>|null  $articles  Null means the articles directory was absent (do not prune).
     * @param  list<EditorialEssay>|null  $editorialEssays  Null means the essays directory was absent (do not prune).
     * @param  list<PoetryLetter>|null  $poetryLetters  Null means the poems directory was absent (do not prune).
     */
    public function __construct(
        public AuthorProfile $authorProfile,
        public PrivacyPolicy $privacyPolicy,
        public ?array $articles = null,
        public ?array $editorialEssays = null,
        public ?array $poetryLetters = null,
    ) {}
}
