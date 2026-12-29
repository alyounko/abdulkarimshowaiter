<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Interview;

use InvalidArgumentException;

final readonly class Interview
{
    public YouTubeVideoId $youtubeId;

    public string $title;

    public string $description;

    public ?int $startSeconds;

    public int $sortOrder;

    public function __construct(
        YouTubeVideoId $youtubeId,
        string $title,
        string $description,
        ?int $startSeconds,
        int $sortOrder,
    ) {
        $trimmedTitle = trim($title);
        if ($trimmedTitle === '') {
            throw new InvalidArgumentException('Interview title must not be empty.');
        }

        $trimmedDescription = trim($description);
        if ($trimmedDescription === '') {
            throw new InvalidArgumentException('Interview description must not be empty.');
        }

        if ($startSeconds !== null && $startSeconds < 0) {
            throw new InvalidArgumentException('Interview startSeconds must not be negative.');
        }

        if ($sortOrder < 1) {
            throw new InvalidArgumentException('Interview sort order must be at least 1.');
        }

        $this->youtubeId = $youtubeId;
        $this->title = $trimmedTitle;
        $this->description = $trimmedDescription;
        $this->startSeconds = $startSeconds !== null && $startSeconds > 0 ? $startSeconds : null;
        $this->sortOrder = $sortOrder;
    }
}
