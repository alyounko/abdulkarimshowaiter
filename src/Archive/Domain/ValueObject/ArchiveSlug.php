<?php

declare(strict_types=1);

namespace Src\Archive\Domain\ValueObject;

use InvalidArgumentException;
use Stringable;

final readonly class ArchiveSlug implements Stringable
{
    public string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);

        if ($trimmed === '' || strlen($trimmed) > 160) {
            throw new InvalidArgumentException('ArchiveSlug must be between 1 and 160 characters.');
        }

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $trimmed) !== 1) {
            throw new InvalidArgumentException(
                sprintf('ArchiveSlug "%s" must be lowercase ASCII kebab-case.', $trimmed),
            );
        }

        $this->value = $trimmed;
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
