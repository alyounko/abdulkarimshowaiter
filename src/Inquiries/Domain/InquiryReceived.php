<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

use DateTimeImmutable;

final readonly class InquiryReceived implements InquiryEvent
{
    public function __construct(
        public InquiryId $inquiryId,
        public SenderName $senderName,
        public SenderEmail $senderEmail,
        public InquiryMessage $message,
        public DateTimeImmutable $submittedAt,
    ) {}

    public function occurredAt(): DateTimeImmutable
    {
        return $this->submittedAt;
    }
}
