<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class SearchResultView
{
    public function __construct(
        public string $title,
        public string $url,
        public string $excerpt,
        public string $kind,
    ) {}

    /**
     * @return array{title: string, url: string, excerpt: string, kind: string}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'url' => $this->url,
            'excerpt' => $this->excerpt,
            'kind' => $this->kind,
        ];
    }
}
