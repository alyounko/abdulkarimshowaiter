<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class ContentSyncReport
{
    public function __construct(
        public bool $authorProfileSynced,
        public bool $privacyPolicySynced,
        public string $sourceDirectory,
        public int $articlesSynced = 0,
        public int $editorialEssaysSynced = 0,
        public int $poetryLettersSynced = 0,
        public int $publicationsSynced = 0,
        public int $artworksSynced = 0,
        public int $aiPortraitsSynced = 0,
        public int $interviewsSynced = 0,
    ) {}
}
