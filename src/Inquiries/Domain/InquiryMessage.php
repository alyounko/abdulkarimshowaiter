<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

final readonly class InquiryMessage
{
    public const MAX_LENGTH = 5000;

    private string $value;

    private function __construct(string $value)
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $value);
        $trimmed = trim($normalized);

        if ($trimmed === '') {
            throw InvalidInquiryValue::emptyMessage();
        }

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw InvalidInquiryValue::messageTooLong(self::MAX_LENGTH);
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
