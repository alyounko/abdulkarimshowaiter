<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class CareerStatView
{
    public function __construct(
        public string $label,
        public int $value,
        public string $icon,
    ) {}
}
