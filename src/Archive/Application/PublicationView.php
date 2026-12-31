<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\Publication\CoverImage;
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

    public function backPath(): string
    {
        return match ($this->type) {
            PublicationType::Book => '/books',
            PublicationType::Diwan => '/diwans',
        };
    }

    public function backAriaLabel(): string
    {
        return match ($this->type) {
            PublicationType::Book => 'العودة للكتب',
            PublicationType::Diwan => 'العودة للدواوين',
        };
    }

    public function downloadFilename(): string
    {
        $cleaned = preg_replace('/[^\p{L}\p{N}\s\-\.]/u', '', $this->title);
        $normalized = trim((string) preg_replace('/\s+/u', ' ', (string) $cleaned));

        if ($normalized === '' || $normalized === '.') {
            $normalized = $this->slug;
        }

        if (preg_match('/\.pdf$/i', $normalized) !== 1) {
            $normalized .= '.pdf';
        }

        return $normalized;
    }

    public function asciiDownloadFilename(): string
    {
        return $this->slug.'.pdf';
    }

    public function formattedPdfSize(): ?string
    {
        if ($this->pdfSizeBytes <= 0) {
            return null;
        }

        if ($this->pdfSizeBytes >= 1024 * 1024) {
            return number_format($this->pdfSizeBytes / (1024 * 1024), 1).' MB';
        }

        return max(1, (int) round($this->pdfSizeBytes / 1024)).' KB';
    }

    public function coverFallbackMimeType(): string
    {
        return (new CoverImage(
            fallbackPath: $this->coverPath,
            webpPath: $this->coverWebpPath,
            width: max(1, $this->coverWidth),
            height: max(1, $this->coverHeight),
        ))->fallbackMimeType();
    }
}
