<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Src\Inquiries\Domain\InquiryMessage;
use Src\Inquiries\Domain\SenderEmail;
use Src\Inquiries\Domain\SenderName;

final class SubmitInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.SenderName::MAX_LENGTH],
            'email' => ['required', 'string', 'max:'.SenderEmail::MAX_LENGTH, 'email:filter'],
            'message' => ['required', 'string', 'max:'.InquiryMessage::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'هذا الحقل مطلوب',
            'name.string' => 'هذا الحقل مطلوب',
            'name.max' => 'الاسم طويل جداً (الحد الأقصى 120 حرفاً)',
            'email.required' => 'أدخل بريداً إلكترونياً صالحاً',
            'email.string' => 'أدخل بريداً إلكترونياً صالحاً',
            'email.email' => 'أدخل بريداً إلكترونياً صالحاً',
            'email.max' => 'أدخل بريداً إلكترونياً صالحاً',
            'message.required' => 'هذا الحقل مطلوب',
            'message.string' => 'هذا الحقل مطلوب',
            'message.max' => 'الرسالة طويلة جداً (الحد الأقصى 5000 حرف)',
        ];
    }

    public function senderName(): string
    {
        return $this->string('name')->toString();
    }

    public function senderEmail(): string
    {
        return $this->string('email')->toString();
    }

    public function inquiryMessage(): string
    {
        return $this->string('message')->toString();
    }
}
