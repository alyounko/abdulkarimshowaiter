<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Content;

final readonly class FrontmatterDocument
{
    /**
     * @param  array<mixed, mixed>  $frontmatter
     */
    public function __construct(
        public array $frontmatter,
        public string $bodyHtml,
    ) {}
}
