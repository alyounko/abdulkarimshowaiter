<?php

declare(strict_types=1);

use Src\Inquiries\Domain\Inquiry;
use Src\Inquiries\Domain\InquiryId;
use Src\Inquiries\Domain\InquiryMessage;
use Src\Inquiries\Domain\InquiryReceived;
use Src\Inquiries\Domain\InvalidInquiryValue;
use Src\Inquiries\Domain\SenderEmail;
use Src\Inquiries\Domain\SenderName;

describe('InquiryId', function (): void {
    it('generates a valid lowercase UUID v4 and accepts canonical UUID strings', function (): void {
        $generated = InquiryId::generate();

        expect($generated->value())->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/');
        expect((string) $generated)->toBe($generated->value());

        $upper = InquiryId::fromString('  '.strtoupper($generated->value()).'  ');
        expect($upper->value())->toBe($generated->value());
        expect($generated->equals($upper))->toBeTrue();
    });

    it('rejects malformed UUID strings', function (string $invalid): void {
        expect(fn () => InquiryId::fromString($invalid))
            ->toThrow(InvalidInquiryValue::class);
    })->with([
        'empty' => [''],
        'not a uuid' => ['not-a-uuid'],
        'short' => ['12345678-1234-1234-1234-12345678901'],
    ]);
});

describe('SenderName', function (): void {
    it('accepts Arabic and Latin names, collapsing internal whitespace and control characters', function (): void {
        $arabic = SenderName::fromString("  محمد\t\n  الشويطر  ");
        expect($arabic->value())->toBe('محمد الشويطر');

        $short = SenderName::fromString('أ');
        expect($short->value())->toBe('أ');

        expect($arabic->equals(SenderName::fromString('محمد الشويطر')))->toBeTrue();
        expect($arabic->equals($short))->toBeFalse();
    });

    it('rejects empty, whitespace-only, control-only, or overly long names', function (string $invalid): void {
        expect(fn () => SenderName::fromString($invalid))
            ->toThrow(InvalidInquiryValue::class);
    })->with([
        'empty' => [''],
        'spaces' => ['     '],
        'control characters only' => ["\t\r\n\x00"],
        'exceeds 120 characters' => [str_repeat('أ', 121)],
    ]);
});

describe('SenderEmail', function (): void {
    it('accepts valid email addresses and normalizes casing and surrounding whitespace', function (): void {
        $email = SenderEmail::fromString('  Reader.Name+archive@Example.ORG  ');

        expect($email->value())->toBe('reader.name+archive@example.org');
        expect($email->equals(SenderEmail::fromString('reader.name+archive@example.org')))->toBeTrue();
    });

    it('rejects empty, malformed, or overly long email addresses', function (string $invalid): void {
        expect(fn () => SenderEmail::fromString($invalid))
            ->toThrow(InvalidInquiryValue::class);
    })->with([
        'empty' => [''],
        'whitespace only' => ['   '],
        'missing at sign' => ['reader.example.org'],
        'missing domain' => ['reader@'],
        'missing tld' => ['reader@localhost'],
        'contains spaces' => ['reader name@example.org'],
        'exceeds 254 characters' => [str_repeat('a', 245).'@example.org'],
    ]);
});

describe('InquiryMessage', function (): void {
    it('accepts Arabic and multi-line messages while normalizing line endings and trimming ends', function (): void {
        $message = InquiryMessage::fromString("  السلام عليكم\r\nأود الإبلاغ عن خطأ مطبعي.\rشكراً لكم.  ");

        expect($message->value())->toBe("السلام عليكم\nأود الإبلاغ عن خطأ مطبعي.\nشكراً لكم.");
        expect($message->equals(InquiryMessage::fromString("السلام عليكم\nأود الإبلاغ عن خطأ مطبعي.\nشكراً لكم.")))->toBeTrue();
    });

    it('rejects empty, whitespace-only, or overly long messages', function (string $invalid): void {
        expect(fn () => InquiryMessage::fromString($invalid))
            ->toThrow(InvalidInquiryValue::class);
    })->with([
        'empty' => [''],
        'whitespace and newlines only' => ["  \r\n\t  "],
        'exceeds 5000 characters' => [str_repeat('ش', 5001)],
    ]);
});

describe('Inquiry aggregate', function (): void {
    it('submits a new inquiry and records a single InquiryReceived domain event', function (): void {
        $id = InquiryId::generate();
        $name = SenderName::fromString('عبدالله السعيد');
        $email = SenderEmail::fromString('abdullah@example.com');
        $message = InquiryMessage::fromString('شكراً على هذا الأرشيف الأدبي الرائع.');
        $submittedAt = new DateTimeImmutable('2026-12-28T20:00:00+00:00');
        $ipHash = hash('sha256', '203.0.113.10');

        $inquiry = Inquiry::submit($id, $name, $email, $message, $submittedAt, $ipHash);

        expect($inquiry->id()->equals($id))->toBeTrue();
        expect($inquiry->senderName()->equals($name))->toBeTrue();
        expect($inquiry->senderEmail()->equals($email))->toBeTrue();
        expect($inquiry->message()->equals($message))->toBeTrue();
        expect($inquiry->submittedAt())->toEqual($submittedAt);
        expect($inquiry->ipHash())->toBe($ipHash);

        $events = $inquiry->pullDomainEvents();
        expect($events)->toHaveCount(1);
        expect($events[0])->toBeInstanceOf(InquiryReceived::class);

        /** @var InquiryReceived $event */
        $event = $events[0];
        expect($event->inquiryId->equals($id))->toBeTrue();
        expect($event->senderName->equals($name))->toBeTrue();
        expect($event->senderEmail->equals($email))->toBeTrue();
        expect($event->message->equals($message))->toBeTrue();
        expect($event->submittedAt)->toEqual($submittedAt);
        expect($event->occurredAt())->toEqual($submittedAt);

        expect($inquiry->pullDomainEvents())->toBe([]);
    });

    it('reconstitutes an existing inquiry without recording new domain events', function (): void {
        $inquiry = Inquiry::reconstitute(
            id: InquiryId::generate(),
            senderName: SenderName::fromString('سارة أحمد'),
            senderEmail: SenderEmail::fromString('sara@example.com'),
            message: InquiryMessage::fromString('استفسار حول أحد الدواوين.'),
            submittedAt: new DateTimeImmutable('2026-12-28T18:30:00+00:00'),
            ipHash: null,
        );

        expect($inquiry->ipHash())->toBeNull();
        expect($inquiry->pullDomainEvents())->toBe([]);
    });
});
