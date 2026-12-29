<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Search;

use Src\Archive\Domain\Text\ArabicTextNormalizer;

final readonly class ArabicSearchQuery
{
    public const MIN_LENGTH = 2;

    public const MAX_TOKENS = 12;

    public string $raw;

    public string $normalized;

    /** @var list<string> */
    public array $tokens;

    public function __construct(string $raw)
    {
        $this->raw = $raw;
        $this->normalized = ArabicTextNormalizer::normalize($raw);

        if ($this->normalized === '') {
            $this->tokens = [];

            return;
        }

        $parts = explode(' ', $this->normalized);
        $unique = [];
        foreach ($parts as $part) {
            if ($part === '' || in_array($part, $unique, true)) {
                continue;
            }
            $unique[] = $part;
            if (count($unique) >= self::MAX_TOKENS) {
                break;
            }
        }

        $this->tokens = $unique;
    }

    public function isSearchable(): bool
    {
        return mb_strlen($this->normalized, 'UTF-8') >= self::MIN_LENGTH;
    }

    public static function escapeLike(string $value): string
    {
        return strtr($value, [
            '\\' => '\\\\',
            '%' => '\\%',
            '_' => '\\_',
        ]);
    }

    /**
     * @return list<string>
     */
    public function likePatterns(): array
    {
        if (! $this->isSearchable()) {
            return [];
        }

        return array_map(
            static fn (string $token): string => '%'.self::escapeLike($token).'%',
            $this->tokens,
        );
    }

    public function matchesNormalizedText(string $normalizedText): bool
    {
        if (! $this->isSearchable() || $this->tokens === []) {
            return false;
        }

        foreach ($this->tokens as $token) {
            if (! str_contains($normalizedText, $token)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compute title relevance tier (lower ranks higher):
     * 0 = exact normalized phrase in title,
     * 1 = all tokens in title,
     * 2 = at least one token in title,
     * 3 = body-only match (no token in title).
     */
    public function titleMatchTier(string $rawTitle): int
    {
        if (! $this->isSearchable()) {
            return 3;
        }

        $normalizedTitle = ArabicTextNormalizer::normalize($rawTitle);

        if (str_contains($normalizedTitle, $this->normalized)) {
            return 0;
        }

        if ($this->matchesNormalizedText($normalizedTitle)) {
            return 1;
        }

        foreach ($this->tokens as $token) {
            if (str_contains($normalizedTitle, $token)) {
                return 2;
            }
        }

        return 3;
    }
}
