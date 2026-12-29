<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Text;

final class ExcerptGenerator
{
    private const DEFAULT_MAX_LENGTH = 220;

    public static function fromPlainText(string $plainText, int $maxLength = self::DEFAULT_MAX_LENGTH): string
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', $plainText) ?? $plainText);

        if ($normalized === '' || mb_strlen($normalized, 'UTF-8') <= $maxLength) {
            return $normalized;
        }

        $slice = mb_substr($normalized, 0, $maxLength, 'UTF-8');
        $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');

        if ($lastSpace !== false && $lastSpace > (int) ($maxLength * 0.6)) {
            $slice = mb_substr($slice, 0, $lastSpace, 'UTF-8');
        }

        $trimmed = preg_replace('/[\s،.,؛:]+$/u', '', $slice) ?? $slice;

        return $trimmed.'...';
    }
}
