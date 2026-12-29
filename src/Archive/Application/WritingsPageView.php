<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class WritingsPageView
{
    /**
     * @param  list<WritingCardView>  $items
     */
    public function __construct(
        public array $items,
        public int $page,
        public int $perPage,
        public int $total,
        public bool $hasMore,
    ) {}
}
