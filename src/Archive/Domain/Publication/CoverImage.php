<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Publication;

use InvalidArgumentException;

final readonly class CoverImage
{
    public string $fallbackPath;

    public string $webpPath;

    public int $width;

    public int $height;

    public function __construct(
        string $fallbackPath,
        string $webpPath,
        int $width,
        int $height,
    ) {
        $trimmedFallback = trim($fallbackPath);
        $trimmedWebp = trim($webpPath);

        if ($trimmedFallback === '' || ! str_starts_with($trimmedFallback, '/')) {
            throw new InvalidArgumentException('Cover fallback path must be a root-relative path starting with "/".');
        }

        if ($trimmedWebp === '' || ! str_starts_with($trimmedWebp, '/')) {
            throw new InvalidArgumentException('Cover WebP path must be a root-relative path starting with "/".');
        }

        if ($width <= 0) {
            throw new InvalidArgumentException('Cover width must be a positive integer.');
        }

        if ($height <= 0) {
            throw new InvalidArgumentException('Cover height must be a positive integer.');
        }

        $this->fallbackPath = $trimmedFallback;
        $this->webpPath = $trimmedWebp;
        $this->width = $width;
        $this->height = $height;
    }

    public function isLandscape(): bool
    {
        return $this->width > $this->height;
    }

    public function fallbackMimeType(): string
    {
        $extension = strtolower(pathinfo($this->fallbackPath, PATHINFO_EXTENSION));

        return match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };
    }
}
