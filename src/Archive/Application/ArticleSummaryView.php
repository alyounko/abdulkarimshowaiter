<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class ArticleSummaryView
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $excerpt,
        public int $sortOrder,
        public ?string $publishedDate,
        public string $url,
    ) {}
}
