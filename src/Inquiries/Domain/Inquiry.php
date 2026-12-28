<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

use DateTimeImmutable;

final class Inquiry
{
    /** @var list<InquiryEvent> */
    private array $domainEvents = [];

    private function __construct(
        private readonly InquiryId $id,
        private readonly SenderName $senderName,
        private readonly SenderEmail $senderEmail,
        private readonly InquiryMessage $message,
        private readonly DateTimeImmutable $submittedAt,
        private readonly ?string $ipHash,
    ) {}

    public static function submit(
        InquiryId $id,
        SenderName $senderName,
        SenderEmail $senderEmail,
        InquiryMessage $message,
        DateTimeImmutable $submittedAt,
        ?string $ipHash = null,
    ): self {
        $inquiry = new self(
            id: $id,
            senderName: $senderName,
            senderEmail: $senderEmail,
            message: $message,
            submittedAt: $submittedAt,
            ipHash: $ipHash,
        );

        $inquiry->domainEvents[] = new InquiryReceived(
            inquiryId: $id,
            senderName: $senderName,
            senderEmail: $senderEmail,
            message: $message,
            submittedAt: $submittedAt,
        );

        return $inquiry;
    }

    public static function reconstitute(
        InquiryId $id,
        SenderName $senderName,
        SenderEmail $senderEmail,
        InquiryMessage $message,
        DateTimeImmutable $submittedAt,
        ?string $ipHash = null,
    ): self {
        return new self(
            id: $id,
            senderName: $senderName,
            senderEmail: $senderEmail,
            message: $message,
            submittedAt: $submittedAt,
            ipHash: $ipHash,
        );
    }

    public function id(): InquiryId
    {
        return $this->id;
    }

    public function senderName(): SenderName
    {
        return $this->senderName;
    }

    public function senderEmail(): SenderEmail
    {
        return $this->senderEmail;
    }

    public function message(): InquiryMessage
    {
        return $this->message;
    }

    public function submittedAt(): DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function ipHash(): ?string
    {
        return $this->ipHash;
    }

    /**
     * @return list<InquiryEvent>
     */
    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}
