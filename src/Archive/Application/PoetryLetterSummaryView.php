<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class PoetryLetterSummaryView
{
    public function __construct(
        public string $slug,
        public string $letterName,
        public string $title,
        public int $sortOrder,
        public string $url,
    ) {}
}
