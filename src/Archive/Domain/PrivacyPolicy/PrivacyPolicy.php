<?php

declare(strict_types=1);

namespace Src\Archive\Domain\PrivacyPolicy;

use InvalidArgumentException;

final readonly class PrivacyPolicy
{
    public string $title;

    public string $subtitle;

    public string $description;

    public string $bodyHtml;

    public string $plainText;

    public function __construct(
        string $title,
        string $subtitle,
        string $description,
        string $bodyHtml,
        string $plainText,
    ) {
        $this->title = self::requireNonEmpty($title, 'PrivacyPolicy title');
        $this->subtitle = self::requireNonEmpty($subtitle, 'PrivacyPolicy subtitle');
        $this->description = self::requireNonEmpty($description, 'PrivacyPolicy description');

        $trimmedHtml = self::requireNonEmpty($bodyHtml, 'PrivacyPolicy bodyHtml');

        if (str_contains($trimmedHtml, '<!-- wp:') || str_contains($trimmedHtml, '<!-- /wp:')) {
            throw new InvalidArgumentException('PrivacyPolicy bodyHtml must not contain WordPress Gutenberg comments.');
        }

        if (preg_match('/<script\b/i', $trimmedHtml) === 1) {
            throw new InvalidArgumentException('PrivacyPolicy bodyHtml must not contain script tags.');
        }

        $this->bodyHtml = $trimmedHtml;
        $this->plainText = self::requireNonEmpty($plainText, 'PrivacyPolicy plainText');
    }

    private static function requireNonEmpty(string $value, string $field): string
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException(sprintf('%s must not be empty.', $field));
        }

        return $trimmed;
    }
}
