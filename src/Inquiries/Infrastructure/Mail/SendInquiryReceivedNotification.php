<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Mail;

use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Support\Facades\Log;
use Src\Inquiries\Domain\InquiryReceived;
use Throwable;

final readonly class SendInquiryReceivedNotification
{
    public function __construct(
        private MailFactory $mail,
    ) {}

    public function handle(InquiryReceived $event): void
    {
        $configuredRecipient = config('inquiries.notify_email');

        if (! is_string($configuredRecipient)) {
            return;
        }

        $recipientEmail = trim($configuredRecipient);

        if ($recipientEmail === '') {
            return;
        }

        try {
            $mailable = new InquiryReceivedMail(
                inquiryId: $event->inquiryId->value(),
                senderName: $event->senderName->value(),
                senderEmail: $event->senderEmail->value(),
                inquiryMessage: $event->message->value(),
                submittedAtFormatted: $event->submittedAt->format('Y-m-d H:i T'),
            );

            $this->mail->mailer()->to($recipientEmail)->send($mailable);
        } catch (Throwable $exception) {
            // The inquiry is already persisted. A mail transport failure must
            // never roll back or reject a visitor's saved inquiry.
            Log::error('Failed to send inquiry notification email.', [
                'inquiry_id' => $event->inquiryId->value(),
                'exception' => $exception,
            ]);
        }
    }
}
