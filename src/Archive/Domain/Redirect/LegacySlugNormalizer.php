<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Redirect;

final class LegacySlugNormalizer
{
    private const MAX_DECODE_ROUNDS = 2;

    /**
     * Valid view modes accepted by ResolveViewMode middleware.
     *
     * @var list<string>
     */
    private const ALLOWED_VIEW_MODES = ['mobile', 'desktop', 'natural'];

    /**
     * Decodes a raw legacy slug up to 2× with rawurldecode, trims outer slashes/whitespace,
     * and folds ASCII letters to lowercase while keeping UTF-8 Arabic intact.
     */
    public static function normalize(string $raw): string
    {
        if (str_contains($raw, "\0")) {
            return '';
        }

        $trimmed = trim($raw, " \t\n\r\0\x0B/");
        if ($trimmed === '') {
            return '';
        }

        $decoded = self::decodeUpToTwice($trimmed);
        $cleaned = trim($decoded);

        if ($cleaned === '') {
            return '';
        }

        return mb_strtolower($cleaned, 'UTF-8');
    }

    /**
     * Returns deterministic lookup candidates covering underscore/hyphen swaps
     * and WordPress `-2` duplicate suffix stripping.
     *
     * @return list<string>
     */
    public static function candidates(string $raw): array
    {
        $base = self::normalize($raw);

        if (! self::isSafeSlugSegment($base)) {
            return [];
        }

        $candidates = [$base];

        if (str_contains($base, '_')) {
            $candidates[] = str_replace('_', '-', $base);
        }

        if (str_contains($base, '-')) {
            $candidates[] = str_replace('-', '_', $base);
        }

        foreach ($candidates as $candidate) {
            if (str_ends_with($candidate, '-2') && strlen($candidate) > 2) {
                $candidates[] = substr($candidate, 0, -2);
            }
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Normalizes a legacy PDF query path (e.g. `2025/02/d8...pdf`) while rejecting
     * traversal segments, schemes, backslashes, control characters, and non-PDF paths.
     */
    public static function normalizePdfPath(string $rawFile): ?string
    {
        if ($rawFile === '' || str_contains($rawFile, "\0")) {
            return null;
        }

        $decoded = self::decodeUpToTwice($rawFile);
        $cleaned = ltrim(trim($decoded), '/');

        if (
            $cleaned === ''
            || preg_match('/[\x00-\x1F\x7F]/', $cleaned) === 1
            || str_contains($cleaned, '..')
            || str_contains($cleaned, '\\')
            || str_contains($cleaned, '://')
            || str_ends_with($cleaned, '/')
        ) {
            return null;
        }

        $normalized = mb_strtolower($cleaned, 'UTF-8');

        if (! str_ends_with($normalized, '.pdf')) {
            return null;
        }

        return $normalized;
    }

    /**
     * Returns the view mode only when it matches one of the explicit allowed values.
     */
    public static function normalizeViewMode(?string $viewMode): ?string
    {
        if ($viewMode === null || ! in_array($viewMode, self::ALLOWED_VIEW_MODES, true)) {
            return null;
        }

        return $viewMode;
    }

    private static function decodeUpToTwice(string $value): string
    {
        $current = $value;

        for ($round = 0; $round < self::MAX_DECODE_ROUNDS; $round++) {
            $next = rawurldecode($current);
            if ($next === $current) {
                break;
            }
            $current = $next;
        }

        return $current;
    }

    private static function isSafeSlugSegment(string $value): bool
    {
        if ($value === '') {
            return false;
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return false;
        }

        if (
            str_contains($value, '/')
            || str_contains($value, '\\')
            || str_contains($value, '..')
        ) {
            return false;
        }

        return true;
    }
}
