<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class PoetryLetterView
{
    public function __construct(
        public string $slug,
        public string $letterName,
        public string $title,
        public string $bodyHtml,
        public int $sortOrder,
    ) {}
}
