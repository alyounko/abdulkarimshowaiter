<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Text;

final readonly class CleanedProseDocument
{
    public function __construct(
        public string $bodyHtml,
        public string $plainText,
        public string $excerpt,
        public string $normalizedSearchText,
        public ?string $authorSignature,
    ) {}
}
