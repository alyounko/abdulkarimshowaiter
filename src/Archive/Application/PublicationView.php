<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\Publication\PublicationType;

final readonly class PublicationView
{
    public function __construct(
        public string $slug,
        public PublicationType $type,
        public string $title,
        public string $coverPath,
        public string $coverWebpPath,
        public int $coverWidth,
        public int $coverHeight,
        public bool $isLandscapeCover,
        public string $pdfPath,
        public int $pdfSizeBytes,
        public ?string $legacyPdfPath,
        public int $sortOrder,
    ) {}

    public function readerPath(): string
    {
        return '/publications/'.$this->slug.'/read';
    }

    public function downloadPath(): string
    {
        return '/publications/'.$this->slug.'/download';
    }

    public function downloadFilename(): string
    {
        return $this->title.'.pdf';
    }

    public function coverFallbackMimeType(): string
    {
        $extension = strtolower(pathinfo($this->coverPath, PATHINFO_EXTENSION));

        return match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };
    }
}
