<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Text;

final class ArabicTextNormalizer
{
    public static function normalize(string $text): string
    {
        // Strip Arabic diacritics (tashkeel U+064B-U+065F, superscript alef U+0670) and tatweel (U+0640)
        $cleaned = preg_replace('/[\x{0640}\x{064B}-\x{065F}\x{0670}]/u', '', $text) ?? $text;

        // Unify alef forms, taa marbuta, and alef maqsura
        $unified = strtr($cleaned, [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ة' => 'ه',
            'ى' => 'ي',
        ]);

        // Lowercase ASCII letters while keeping UTF-8 Arabic intact
        $lowercased = mb_strtolower($unified, 'UTF-8');

        // Collapse whitespace (including NBSP and newlines) to a single space
        $collapsed = preg_replace('/[\s\x{00A0}]+/u', ' ', $lowercased) ?? $lowercased;

        return trim($collapsed);
    }
}
