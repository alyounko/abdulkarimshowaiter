<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Interview;

use InvalidArgumentException;
use Stringable;

final readonly class YouTubeVideoId implements Stringable
{
    public string $value;

    public function __construct(string $value)
    {
        if (preg_match('/\A[A-Za-z0-9_-]{11}\z/', $value) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'YouTube video ID must be exactly 11 ASCII characters matching [A-Za-z0-9_-], got "%s".',
                $value,
            ));
        }

        $this->value = $value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
