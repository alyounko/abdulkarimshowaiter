<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\Gallery\GalleryItem;

final readonly class GalleryItemView
{
    public function __construct(
        public string $slug,
        public string $label,
        public string $imagePath,
        public string $webpPath,
        public int $sortOrder,
    ) {}

    public function imageMimeType(): string
    {
        return GalleryItem::mimeTypeForPath($this->imagePath);
    }
}
