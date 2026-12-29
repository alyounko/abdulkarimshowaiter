<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Gallery;

use InvalidArgumentException;

final readonly class GalleryItem
{
    private const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public GalleryCollection $collection;

    public string $slug;

    public string $label;

    public string $imagePath;

    public string $webpPath;

    public int $sortOrder;

    public function __construct(
        GalleryCollection $collection,
        string $slug,
        string $label,
        string $imagePath,
        string $webpPath,
        int $sortOrder,
    ) {
        $trimmedSlug = trim($slug);
        $trimmedLabel = trim($label);
        $trimmedImagePath = trim($imagePath);
        $trimmedWebpPath = trim($webpPath);

        if ($trimmedSlug === '' || preg_match(self::SLUG_PATTERN, $trimmedSlug) !== 1) {
            throw new InvalidArgumentException(sprintf('Gallery item slug "%s" must be lowercase ASCII kebab-case.', $slug));
        }

        if ($trimmedLabel === '') {
            throw new InvalidArgumentException('Gallery item label must not be empty.');
        }

        if ($trimmedImagePath === '' || ! str_starts_with($trimmedImagePath, '/')) {
            throw new InvalidArgumentException('Gallery item image path must be a root-relative path starting with "/".');
        }

        $imageExt = strtolower(pathinfo($trimmedImagePath, PATHINFO_EXTENSION));
        if (! in_array($imageExt, ['png', 'jpg', 'jpeg'], true)) {
            throw new InvalidArgumentException(sprintf(
                'Gallery item image path "%s" must be a non-WebP fallback image (.png, .jpg, or .jpeg).',
                $imagePath,
            ));
        }

        if ($trimmedWebpPath === '' || ! str_starts_with($trimmedWebpPath, '/') || strtolower(pathinfo($trimmedWebpPath, PATHINFO_EXTENSION)) !== 'webp') {
            throw new InvalidArgumentException(sprintf(
                'Gallery item WebP path "%s" must be a root-relative ".webp" path.',
                $webpPath,
            ));
        }

        if ($sortOrder < 1) {
            throw new InvalidArgumentException('Gallery item sort order must be a positive integer.');
        }

        $this->collection = $collection;
        $this->slug = $trimmedSlug;
        $this->label = $trimmedLabel;
        $this->imagePath = $trimmedImagePath;
        $this->webpPath = $trimmedWebpPath;
        $this->sortOrder = $sortOrder;
    }

    public function imageMimeType(): string
    {
        return self::mimeTypeForPath($this->imagePath);
    }

    public static function mimeTypeForPath(string $path): string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }
}
