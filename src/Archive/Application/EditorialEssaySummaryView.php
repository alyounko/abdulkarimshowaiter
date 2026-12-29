<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final readonly class EditorialEssaySummaryView
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $excerpt,
        public EditorialEssayHub $contextualHub,
        public ?string $publishedDate,
        public string $url,
    ) {}
}
