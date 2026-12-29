<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class ArticleView
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $bodyHtml,
        public string $excerpt,
        public ?string $authorSignature,
        public ?string $publishedDate,
        public int $sortOrder,
    ) {}

    public function hasEmbeddedAuthorBlock(): bool
    {
        return str_contains($this->bodyHtml, 'article-author');
    }

    /**
     * @return list<string>
     */
    public function authorSignatureLines(): array
    {
        if ($this->authorSignature === null) {
            return [];
        }

        $parts = preg_split('/\R/u', $this->authorSignature);
        if ($parts === false) {
            return [];
        }

        $lines = [];
        foreach ($parts as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $lines[] = $trimmed;
            }
        }

        return $lines;
    }
}
