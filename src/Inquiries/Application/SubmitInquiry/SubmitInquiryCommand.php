<?php

declare(strict_types=1);

namespace Src\Inquiries\Application\SubmitInquiry;

final readonly class SubmitInquiryCommand
{
    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $message,
        public ?string $ipHash = null,
    ) {}
}
