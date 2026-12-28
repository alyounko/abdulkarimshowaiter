<?php

declare(strict_types=1);

namespace Src\Archive\Domain\AuthorProfile;

use InvalidArgumentException;

final readonly class CareerStat
{
    public string $label;

    public int $value;

    public string $icon;

    public function __construct(string $label, int $value, string $icon)
    {
        $trimmedLabel = trim($label);
        $trimmedIcon = trim($icon);

        if ($trimmedLabel === '') {
            throw new InvalidArgumentException('CareerStat label must not be empty.');
        }

        if ($value < 0) {
            throw new InvalidArgumentException('CareerStat value must be zero or positive.');
        }

        if ($trimmedIcon === '') {
            throw new InvalidArgumentException('CareerStat icon must not be empty.');
        }

        $this->label = $trimmedLabel;
        $this->value = $value;
        $this->icon = $trimmedIcon;
    }
}
