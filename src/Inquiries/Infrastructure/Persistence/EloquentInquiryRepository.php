<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Persistence;

use DateTimeImmutable;
use Src\Inquiries\Domain\Inquiry;
use Src\Inquiries\Domain\InquiryId;
use Src\Inquiries\Domain\InquiryMessage;
use Src\Inquiries\Domain\InquiryRepository;
use Src\Inquiries\Domain\SenderEmail;
use Src\Inquiries\Domain\SenderName;

final class EloquentInquiryRepository implements InquiryRepository
{
    public function save(Inquiry $inquiry): void
    {
        InquiryRecord::query()->updateOrCreate(
            ['id' => $inquiry->id()->value()],
            [
                'sender_name' => $inquiry->senderName()->value(),
                'sender_email' => $inquiry->senderEmail()->value(),
                'message' => $inquiry->message()->value(),
                'ip_hash' => $inquiry->ipHash(),
                'submitted_at' => $inquiry->submittedAt(),
            ],
        );
    }

    public function findById(InquiryId $id): ?Inquiry
    {
        $record = InquiryRecord::query()->find($id->value());

        if (! $record instanceof InquiryRecord) {
            return null;
        }

        return Inquiry::reconstitute(
            id: InquiryId::fromString($record->id),
            senderName: SenderName::fromString($record->sender_name),
            senderEmail: SenderEmail::fromString($record->sender_email),
            message: InquiryMessage::fromString($record->message),
            submittedAt: DateTimeImmutable::createFromInterface($record->submitted_at),
            ipHash: $record->ip_hash,
        );
    }
}
