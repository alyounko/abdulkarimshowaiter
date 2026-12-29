<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class InquiryReceivedMail extends Mailable
{
    public function __construct(
        public readonly string $inquiryId,
        public readonly string $senderName,
        public readonly string $senderEmail,
        public readonly string $inquiryMessage,
        public readonly string $submittedAtFormatted,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: "رسالة جديدة من موقع د. عبد الكريم الشويطر - {$this->senderName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.inquiry-received',
            text: 'emails.inquiry-received-text',
        );
    }
}
