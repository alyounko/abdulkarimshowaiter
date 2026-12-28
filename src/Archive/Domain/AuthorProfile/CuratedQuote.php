<?php

declare(strict_types=1);

namespace Src\Archive\Domain\AuthorProfile;

use InvalidArgumentException;

final readonly class CuratedQuote
{
    public string $text;

    public function __construct(string $text)
    {
        $trimmed = trim($text);

        if ($trimmed === '') {
            throw new InvalidArgumentException('CuratedQuote text must not be empty.');
        }

        $this->text = $trimmed;
    }
}
