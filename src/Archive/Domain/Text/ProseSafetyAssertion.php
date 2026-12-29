<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Text;

use InvalidArgumentException;

final class ProseSafetyAssertion
{
    public static function assertCleanHtml(string $html, string $context): void
    {
        if (str_contains($html, '<!-- wp:') || str_contains($html, '<!-- /wp:')) {
            throw new InvalidArgumentException(sprintf('%s bodyHtml must not contain WordPress Gutenberg comments.', $context));
        }

        if (preg_match('/<script\b/i', $html) === 1) {
            throw new InvalidArgumentException(sprintf('%s bodyHtml must not contain script tags.', $context));
        }

        if (preg_match('/<(?:iframe|object|embed|style)\b/i', $html) === 1) {
            throw new InvalidArgumentException(sprintf('%s bodyHtml must not contain iframe, object, embed, or style tags.', $context));
        }

        if (preg_match('/\bon(?:error|load)\s*=/i', $html) === 1 || preg_match('/<[^>]+\bon[a-z]+\s*=/i', $html) === 1) {
            throw new InvalidArgumentException(sprintf('%s bodyHtml must not contain inline event handler attributes.', $context));
        }

        if (preg_match('/javascript\s*:/i', $html) === 1) {
            throw new InvalidArgumentException(sprintf('%s bodyHtml must not contain javascript: URIs.', $context));
        }

        if (stripos($html, 'wordpress.com') !== false) {
            throw new InvalidArgumentException(sprintf('%s bodyHtml must not contain wordpress.com URLs.', $context));
        }

        if (stripos($html, 'abdulkarymalshowaiter.com') !== false) {
            throw new InvalidArgumentException(sprintf('%s bodyHtml must not contain abdulkarymalshowaiter.com URLs.', $context));
        }
    }

    public static function requireNonEmpty(string $value, string $field): string
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException(sprintf('%s must not be empty.', $field));
        }

        return $trimmed;
    }

    /**
     * @param  array<int, string>  $legacySlugs
     * @return list<string>
     */
    public static function normalizeLegacySlugs(array $legacySlugs): array
    {
        $unique = [];

        foreach ($legacySlugs as $slug) {
            $trimmed = trim($slug);
            if ($trimmed === '') {
                continue;
            }
            $unique[$trimmed] = $trimmed;
        }

        return array_values($unique);
    }
}
