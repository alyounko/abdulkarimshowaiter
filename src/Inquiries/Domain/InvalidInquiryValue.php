<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

use InvalidArgumentException;

final class InvalidInquiryValue extends InvalidArgumentException
{
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }

    public static function invalidInquiryId(string $value): self
    {
        return new self('id', "Invalid inquiry UUID: '{$value}'.");
    }

    public static function emptySenderName(): self
    {
        return new self('name', 'Sender name must not be empty.');
    }

    public static function senderNameTooLong(int $maxLength): self
    {
        return new self('name', "Sender name must not exceed {$maxLength} characters.");
    }

    public static function invalidSenderEmail(string $value): self
    {
        return new self('email', "Invalid sender email address: '{$value}'.");
    }

    public static function emptyMessage(): self
    {
        return new self('message', 'Inquiry message must not be empty.');
    }

    public static function messageTooLong(int $maxLength): self
    {
        return new self('message', "Inquiry message must not exceed {$maxLength} characters.");
    }
}
