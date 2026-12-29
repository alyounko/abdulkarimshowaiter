<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class WritingCardView
{
    /**
     * @param  'article'|'editorial_essay'  $kind
     */
    public function __construct(
        public string $slug,
        public string $title,
        public string $excerpt,
        public ?string $publishedDate,
        public string $url,
        public string $kind,
    ) {}
}
