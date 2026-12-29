<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class HomeHubCardView
{
    public function __construct(
        public string $title,
        public string $description,
        public string $url,
        public string $imageFallbackPath,
        public string $imageWebpPath,
        public string $imageAlt,
        public string $imageFallbackMimeType = 'image/png',
    ) {}
}
