<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http;

use Src\Archive\Application\PublicationView;

final readonly class PublicationPdfFileResolver
{
    public function __construct(
        private string $publicRoot,
        private string $publicationsDirectory,
    ) {}

    public function resolveExistingPath(PublicationView $publication): ?string
    {
        $allowedDirectory = realpath($this->publicationsDirectory);
        if ($allowedDirectory === false || ! is_dir($allowedDirectory)) {
            return null;
        }

        $relativePath = ltrim($publication->pdfPath, '/');
        if ($relativePath === '' || str_contains($relativePath, "\0") || str_contains($relativePath, '..')) {
            return null;
        }

        $candidatePath = $this->publicRoot.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
        $resolvedPath = realpath($candidatePath);
        if ($resolvedPath === false || ! is_file($resolvedPath)) {
            return null;
        }

        $allowedPrefix = rtrim($allowedDirectory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($resolvedPath, $allowedPrefix)) {
            return null;
        }

        if (strtolower(pathinfo($resolvedPath, PATHINFO_EXTENSION)) !== 'pdf') {
            return null;
        }

        return $resolvedPath;
    }
}
