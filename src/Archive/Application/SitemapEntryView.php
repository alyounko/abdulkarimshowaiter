<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class SitemapEntryView
{
    /**
     * @param  list<string>  $images
     */
    public function __construct(
        public string $path,
        public ?string $lastModified,
        public string $changeFreq,
        public string $priority,
        public array $images = [],
    ) {}

    public function url(string $baseUrl): string
    {
        $normalizedBase = rtrim($baseUrl, '/');
        $normalizedPath = '/'.ltrim($this->path, '/');

        return $normalizedBase.$normalizedPath;
    }

    /**
     * @return list<string>
     */
    public function imageUrls(string $baseUrl): array
    {
        $normalizedBase = rtrim($baseUrl, '/');

        return array_map(
            static fn (string $imagePath): string => str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')
                ? $imagePath
                : $normalizedBase.'/'.ltrim($imagePath, '/'),
            $this->images,
        );
    }
}
