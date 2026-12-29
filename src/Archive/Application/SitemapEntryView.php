<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class SitemapEntryView
{
    public function __construct(
        public string $path,
        public ?string $lastModified,
        public string $changeFreq,
        public string $priority,
    ) {}

    public function url(string $baseUrl): string
    {
        $normalizedBase = rtrim($baseUrl, '/');
        $normalizedPath = '/'.ltrim($this->path, '/');

        return $normalizedBase.$normalizedPath;
    }
}
