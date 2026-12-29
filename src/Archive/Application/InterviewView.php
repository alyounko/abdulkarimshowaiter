<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class InterviewView
{
    public function __construct(
        public string $youtubeId,
        public string $title,
        public string $description,
        public ?int $startSeconds,
        public int $sortOrder,
    ) {}

    public function embedUrl(): string
    {
        $url = sprintf('https://www.youtube.com/embed/%s?autoplay=1&rel=0', $this->youtubeId);

        if ($this->startSeconds !== null && $this->startSeconds > 0) {
            $url .= sprintf('&start=%d', $this->startSeconds);
        }

        return $url;
    }

    public function watchUrl(): string
    {
        $url = sprintf('https://www.youtube.com/watch?v=%s', $this->youtubeId);

        if ($this->startSeconds !== null && $this->startSeconds > 0) {
            $url .= sprintf('&t=%ds', $this->startSeconds);
        }

        return $url;
    }

    public function thumbnailUrl(): string
    {
        return sprintf('https://img.youtube.com/vi/%s/hqdefault.jpg', $this->youtubeId);
    }
}
