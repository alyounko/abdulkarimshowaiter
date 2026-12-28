<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

final readonly class SenderName
{
    public const MAX_LENGTH = 120;

    private string $value;

    private function __construct(string $value)
    {
        $singleLine = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? $value;
        $trimmed = trim(preg_replace('/\s+/u', ' ', $singleLine) ?? $singleLine);

        if ($trimmed === '') {
            throw InvalidInquiryValue::emptySenderName();
        }

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw InvalidInquiryValue::senderNameTooLong(self::MAX_LENGTH);
        }

        $this->value = $trimmed;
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
