<?php

declare(strict_types=1);

namespace Src\Archive\Domain\AuthorProfile;

use InvalidArgumentException;

final readonly class PortraitImage
{
    public string $fallbackPath;

    public string $webpPath;

    public string $alt;

    public function __construct(string $fallbackPath, string $webpPath, string $alt)
    {
        $trimmedFallback = trim($fallbackPath);
        $trimmedWebp = trim($webpPath);
        $trimmedAlt = trim($alt);

        if ($trimmedFallback === '' || ! str_starts_with($trimmedFallback, '/')) {
            throw new InvalidArgumentException('Portrait fallback path must be a root-relative path starting with "/".');
        }

        if ($trimmedWebp === '' || ! str_starts_with($trimmedWebp, '/')) {
            throw new InvalidArgumentException('Portrait WebP path must be a root-relative path starting with "/".');
        }

        if ($trimmedAlt === '') {
            throw new InvalidArgumentException('Portrait alt text must not be empty.');
        }

        $this->fallbackPath = $trimmedFallback;
        $this->webpPath = $trimmedWebp;
        $this->alt = $trimmedAlt;
    }
}
