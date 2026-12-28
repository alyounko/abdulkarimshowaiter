<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Text;

final class HtmlPlainTextExtractor
{
    public static function extract(string $html): string
    {
        $withSpaces = preg_replace('/<\/(?:p|div|li|h[1-6]|pre|blockquote)>/i', ' ', $html) ?? $html;
        $withSpaces = preg_replace('/<br\s*\/?>/i', ' ', $withSpaces) ?? $withSpaces;
        $stripped = strip_tags($withSpaces);
        $decoded = html_entity_decode($stripped, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/\s+/u', ' ', $decoded) ?? $decoded;

        return trim($normalized);
    }
}
