<?php

declare(strict_types=1);

namespace Src\Archive\Application\Import;

final readonly class LegacyProseRow
{
    public function __construct(
        public int $postId,
        public string $slug,
        public string $title,
        public string $rawHtml,
        public ?string $publishedDate,
    ) {}
}
