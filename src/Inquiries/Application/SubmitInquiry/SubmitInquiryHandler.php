<?php

declare(strict_types=1);

namespace Src\Inquiries\Application\SubmitInquiry;

use Src\Inquiries\Application\Port\InquiryClock;
use Src\Inquiries\Application\Port\InquiryEventDispatcher;
use Src\Inquiries\Domain\Inquiry;
use Src\Inquiries\Domain\InquiryId;
use Src\Inquiries\Domain\InquiryMessage;
use Src\Inquiries\Domain\InquiryRepository;
use Src\Inquiries\Domain\SenderEmail;
use Src\Inquiries\Domain\SenderName;

final readonly class SubmitInquiryHandler implements SubmitInquiry
{
    public function __construct(
        private InquiryRepository $inquiries,
        private InquiryClock $clock,
        private InquiryEventDispatcher $events,
    ) {}

    public function handle(SubmitInquiryCommand $command): InquiryId
    {
        $id = InquiryId::generate();

        $inquiry = Inquiry::submit(
            id: $id,
            senderName: SenderName::fromString($command->senderName),
            senderEmail: SenderEmail::fromString($command->senderEmail),
            message: InquiryMessage::fromString($command->message),
            submittedAt: $this->clock->now(),
            ipHash: $command->ipHash,
        );

        // Persist before dispatching notification events so an inquiry is never lost if mail fails.
        $this->inquiries->save($inquiry);
        $this->events->dispatch(...$inquiry->pullDomainEvents());

        return $id;
    }
}
