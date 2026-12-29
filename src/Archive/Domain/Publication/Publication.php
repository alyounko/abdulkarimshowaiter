<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Publication;

use InvalidArgumentException;

final readonly class Publication
{
    private const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public string $slug;

    public PublicationType $type;

    public string $title;

    public CoverImage $cover;

    public string $pdfPath;

    public int $pdfSizeBytes;

    public ?string $legacyPdfPath;

    public int $sortOrder;

    public function __construct(
        string $slug,
        PublicationType $type,
        string $title,
        CoverImage $cover,
        string $pdfPath,
        int $pdfSizeBytes,
        ?string $legacyPdfPath,
        int $sortOrder,
    ) {
        $trimmedSlug = trim($slug);
        if (preg_match(self::SLUG_PATTERN, $trimmedSlug) !== 1) {
            throw new InvalidArgumentException(sprintf('Publication slug "%s" must be lowercase ASCII kebab-case.', $slug));
        }

        $trimmedTitle = trim($title);
        if ($trimmedTitle === '') {
            throw new InvalidArgumentException('Publication title must not be empty.');
        }

        $trimmedPdfPath = trim($pdfPath);
        if ($trimmedPdfPath === '' || ! str_starts_with($trimmedPdfPath, '/') || ! str_ends_with(strtolower($trimmedPdfPath), '.pdf')) {
            throw new InvalidArgumentException('Publication PDF path must be a root-relative .pdf path starting with "/".');
        }

        if ($pdfSizeBytes <= 0) {
            throw new InvalidArgumentException('Publication PDF size must be a positive byte count.');
        }

        $normalizedLegacyPdfPath = null;
        if ($legacyPdfPath !== null) {
            $trimmedLegacy = trim($legacyPdfPath);
            if ($trimmedLegacy === '' || str_starts_with($trimmedLegacy, '/') || ! str_ends_with(strtolower($trimmedLegacy), '.pdf')) {
                throw new InvalidArgumentException('Legacy PDF path must be a relative .pdf path without a leading "/".');
            }
            $normalizedLegacyPdfPath = $trimmedLegacy;
        }

        if ($sortOrder < 0) {
            throw new InvalidArgumentException('Publication sort order must be zero or positive.');
        }

        $this->slug = $trimmedSlug;
        $this->type = $type;
        $this->title = $trimmedTitle;
        $this->cover = $cover;
        $this->pdfPath = $trimmedPdfPath;
        $this->pdfSizeBytes = $pdfSizeBytes;
        $this->legacyPdfPath = $normalizedLegacyPdfPath;
        $this->sortOrder = $sortOrder;
    }

    public function isLandscapeCover(): bool
    {
        return $this->cover->isLandscape();
    }
}
