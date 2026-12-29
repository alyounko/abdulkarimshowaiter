<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

final readonly class SenderEmail
{
    public const MAX_LENGTH = 254;

    private string $value;

    private function __construct(string $value)
    {
        $normalized = strtolower(trim($value));

        if ($normalized === '' || strlen($normalized) > self::MAX_LENGTH || ! filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            throw InvalidInquiryValue::invalidSenderEmail($value);
        }

        $this->value = $normalized;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
