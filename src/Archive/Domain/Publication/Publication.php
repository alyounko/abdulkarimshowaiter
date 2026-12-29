<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Publication;

use InvalidArgumentException;
use Src\Archive\Domain\ValueObject\ArchiveSlug;

final readonly class Publication
{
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
        $validatedSlug = (new ArchiveSlug($slug))->value;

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

        $this->slug = $validatedSlug;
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
