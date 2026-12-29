<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Search;

use Src\Archive\Domain\Text\ArabicTextNormalizer;
use Src\Archive\Domain\Text\ExcerptGenerator;

final class SearchExcerptBuilder
{
    private const DEFAULT_MAX_LENGTH = 200;

    private const LEAD_CONTEXT_CHARS = 60;

    /** @var array<string, string> */
    private const CHAR_REPLACEMENTS = [
        'أ' => 'ا',
        'إ' => 'ا',
        'آ' => 'ا',
        'ٱ' => 'ا',
        'ة' => 'ه',
        'ى' => 'ي',
    ];

    public static function aroundQuery(
        string $plainText,
        ArabicSearchQuery $query,
        int $maxLength = self::DEFAULT_MAX_LENGTH,
    ): string {
        $clean = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $plainText) ?? $plainText);

        if ($clean === '' || mb_strlen($clean, 'UTF-8') <= $maxLength) {
            return $clean;
        }

        $matchPosition = self::findMatchPosition($clean, $query);

        if ($matchPosition === null || $matchPosition <= self::LEAD_CONTEXT_CHARS) {
            return ExcerptGenerator::fromPlainText($clean, $maxLength);
        }

        $totalLength = mb_strlen($clean, 'UTF-8');
        $start = $matchPosition - self::LEAD_CONTEXT_CHARS;

        // Snap start forward to the next word boundary when possible so we don't slice mid-word.
        $nextSpace = mb_strpos($clean, ' ', $start, 'UTF-8');
        if ($nextSpace !== false && ($nextSpace - $start) < 20 && $nextSpace < $matchPosition) {
            $start = $nextSpace + 1;
        }

        $slice = mb_substr($clean, $start, $maxLength, 'UTF-8');
        $hasTrailing = ($start + mb_strlen($slice, 'UTF-8')) < $totalLength;

        if ($hasTrailing) {
            $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
            if ($lastSpace !== false && $lastSpace > (int) ($maxLength * 0.6)) {
                $slice = mb_substr($slice, 0, $lastSpace, 'UTF-8');
            }
        }

        $trimmed = preg_replace('/[\s،.,؛:]+$/u', '', $slice) ?? $slice;
        $suffix = $hasTrailing ? '...' : '';

        return '...'.$trimmed.$suffix;
    }

    private static function findMatchPosition(string $clean, ArabicSearchQuery $query): ?int
    {
        if (! $query->isSearchable()) {
            return null;
        }

        $chars = preg_split('//u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false || $chars === []) {
            return null;
        }

        $normalizedBuffer = '';
        $origIndices = [];

        foreach ($chars as $index => $char) {
            if (preg_match('/^[\x{0640}\x{064B}-\x{065F}\x{0670}]$/u', $char) === 1) {
                continue;
            }

            $mapped = self::CHAR_REPLACEMENTS[$char] ?? mb_strtolower($char, 'UTF-8');
            $normalizedBuffer .= $mapped;
            $origIndices[] = $index;
        }

        $normalizedPos = mb_strpos($normalizedBuffer, $query->normalized, 0, 'UTF-8');
        if ($normalizedPos === false) {
            foreach ($query->tokens as $token) {
                $tokenPos = mb_strpos($normalizedBuffer, $token, 0, 'UTF-8');
                if ($tokenPos !== false) {
                    $normalizedPos = $tokenPos;
                    break;
                }
            }
        }

        if ($normalizedPos === false) {
            // Fallback check in case normalization differed on edge Unicode sequences
            $fallbackNorm = ArabicTextNormalizer::normalize($clean);
            if (! str_contains($fallbackNorm, $query->tokens[0])) {
                return null;
            }

            return 0;
        }

        return $origIndices[$normalizedPos] ?? null;
    }
}
