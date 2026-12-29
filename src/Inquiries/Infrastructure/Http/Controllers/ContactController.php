<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Src\Inquiries\Application\SubmitInquiry\SubmitInquiry;
use Src\Inquiries\Application\SubmitInquiry\SubmitInquiryCommand;
use Src\Inquiries\Domain\InvalidInquiryValue;
use Src\Inquiries\Infrastructure\Http\Requests\SubmitInquiryRequest;

final readonly class ContactController
{
    public function __construct(
        private SubmitInquiry $submitInquiry,
    ) {}

    public function show(): View
    {
        return view('pages.contact');
    }

    public function store(SubmitInquiryRequest $request): RedirectResponse
    {
        $ip = $request->ip();
        $appKey = config('app.key');
        $ipHash = is_string($ip) && $ip !== ''
            ? hash_hmac('sha256', $ip, is_string($appKey) ? $appKey : '')
            : null;

        try {
            $this->submitInquiry->handle(new SubmitInquiryCommand(
                senderName: $request->senderName(),
                senderEmail: $request->senderEmail(),
                message: $request->inquiryMessage(),
                ipHash: $ipHash,
            ));
        } catch (InvalidInquiryValue $exception) {
            return redirect()
                ->route('contact.show')
                ->withInput()
                ->withErrors([$exception->field => $this->arabicMessageForField($exception->field)]);
        }

        return redirect()
            ->route('contact.show')
            ->with('inquiry_sent', true);
    }

    private function arabicMessageForField(string $field): string
    {
        return match ($field) {
            'email' => 'أدخل بريداً إلكترونياً صالحاً',
            default => 'هذا الحقل مطلوب',
        };
    }
}
