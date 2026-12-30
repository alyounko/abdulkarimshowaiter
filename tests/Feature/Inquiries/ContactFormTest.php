<?php

declare(strict_types=1);

use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Src\Inquiries\Domain\Inquiry;
use Src\Inquiries\Domain\InquiryId;
use Src\Inquiries\Domain\InquiryMessage;
use Src\Inquiries\Domain\InquiryRepository;
use Src\Inquiries\Domain\SenderEmail;
use Src\Inquiries\Domain\SenderName;
use Src\Inquiries\Infrastructure\Mail\InquiryReceivedMail;

beforeEach(function (): void {
    RateLimiter::clear('inquiries|127.0.0.1');
});

it('renders the Arabic contact page with CSRF token, phone number, and honeypot fields when enabled', function (): void {
    config([
        'honeypot.enabled' => true,
        'honeypot.randomize_name_field_name' => false,
    ]);

    $response = $this->get('/contact');

    $response
        ->assertOk()
        ->assertSee('للتواصل مع إدارة الموقع', false)
        ->assertSee('لإبلاغنا عن أي أخطاء أو استفسارات، يرجى استخدام النموذج أدناه.', false)
        ->assertSee('<bdi dir="ltr">+967 777-403-800</bdi>', false)
        ->assertSee('href="tel:+967777403800"', false)
        ->assertSee('id="contact-form"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="message"', false)
        ->assertSee('name="my_name"', false)
        ->assertSee('name="valid_from"', false)
        ->assertSee('/build/assets/contact-', false)
        ->assertSee('إرسال الرسالة', false);
});

it('persists a valid inquiry, redirects via PRG with Arabic confirmation, and sends notification when configured', function (): void {
    Mail::fake();
    config(['inquiries.notify_email' => 'owner@example.com']);

    $response = $this->post('/contact', [
        'name' => '  سالم الحداد  ',
        'email' => '  SALEM@Example.COM ',
        'message' => 'أرغب بالاستفسار عن أحد الدواوين الشعرية.',
    ]);

    $response
        ->assertRedirect('/contact')
        ->assertSessionHas('inquiry_sent', true);

    $this->assertDatabaseCount('inquiries', 1);
    $this->assertDatabaseHas('inquiries', [
        'sender_name' => 'سالم الحداد',
        'sender_email' => 'salem@example.com',
        'message' => 'أرغب بالاستفسار عن أحد الدواوين الشعرية.',
    ]);
    expect(file_exists(base_path('data/contact-messages.txt')))->toBeFalse();

    $followUp = $this->get('/contact');
    $followUp
        ->assertOk()
        ->assertSee('تم الإرسال بنجاح', false)
        ->assertSee('شكراً لتواصلكم معنا. سنعود إليكم في أقرب وقت ممكن.', false);

    // Flash message does not persist on a subsequent visit.
    $this->get('/contact')
        ->assertOk()
        ->assertDontSee('تم الإرسال بنجاح', false);

    Mail::assertSent(InquiryReceivedMail::class, function (InquiryReceivedMail $mail): bool {
        $mail->assertSeeInHtml('سالم الحداد');
        $mail->assertSeeInHtml('salem@example.com');
        $mail->assertSeeInHtml('أرغب بالاستفسار عن أحد الدواوين الشعرية.');
        $mail->assertSeeInText('سالم الحداد');
        $mail->assertSeeInText('salem@example.com');
        $mail->assertSeeInText('أرغب بالاستفسار عن أحد الدواوين الشعرية.');

        return $mail->hasTo('owner@example.com')
            && $mail->hasReplyTo('salem@example.com')
            && $mail->senderName === 'سالم الحداد'
            && $mail->senderEmail === 'salem@example.com'
            && $mail->inquiryMessage === 'أرغب بالاستفسار عن أحد الدواوين الشعرية.';
    });
});

it('persists the inquiry and skips email notification when notify_email is not configured', function (): void {
    Mail::fake();
    config(['inquiries.notify_email' => '']);

    $this->post('/contact', [
        'name' => 'نورة القحطاني',
        'email' => 'noura@example.com',
        'message' => 'شكراً لجهودكم في حفظ هذا الأرشيف.',
    ])
        ->assertRedirect('/contact')
        ->assertSessionHas('inquiry_sent', true);

    $this->assertDatabaseCount('inquiries', 1);
    Mail::assertNothingSent();
});

it('returns legacy Arabic validation feedback for empty and malformed submissions without persisting', function (): void {
    Mail::fake();

    $response = $this->from('/contact')->post('/contact', [
        'name' => '',
        'email' => 'not-valid',
        'message' => '',
    ]);

    $response
        ->assertRedirect('/contact')
        ->assertSessionHasErrors([
            'name' => 'هذا الحقل مطلوب',
            'email' => 'أدخل بريداً إلكترونياً صالحاً',
            'message' => 'هذا الحقل مطلوب',
        ]);

    $this->assertDatabaseCount('inquiries', 0);
    Mail::assertNothingSent();

    $this->followingRedirects()
        ->from('/contact')
        ->post('/contact', [
            'name' => '',
            'email' => 'not-valid',
            'message' => '',
        ])
        ->assertOk()
        ->assertSee('يرجى مراجعة الحقول المحددة أدناه قبل الإرسال', false)
        ->assertSee('هذا الحقل مطلوب', false)
        ->assertSee('أدخل بريداً إلكترونياً صالحاً', false)
        ->assertSee('is-invalid', false)
        ->assertSee('value="not-valid"', false);
});

it('silently traps honeypot spam submissions without persisting or sending email', function (): void {
    Mail::fake();
    config([
        'honeypot.enabled' => true,
        'honeypot.randomize_name_field_name' => false,
        'inquiries.notify_email' => 'owner@example.com',
    ]);

    $response = $this->post('/contact', [
        'name' => 'Spam Bot',
        'email' => 'bot@spam.example',
        'message' => 'Buy cheap links now.',
        'my_name' => 'filled-by-bot',
        'valid_from' => encrypt(now()->subMinutes(5)->timestamp),
    ]);

    $response->assertOk();
    expect($response->getContent())->toBe('');
    $this->assertDatabaseCount('inquiries', 0);
    Mail::assertNothingSent();

    // Instantaneous bot submission (valid_from in the future / under threshold) is also trapped.
    $tooFast = $this->post('/contact', [
        'name' => 'Fast Bot',
        'email' => 'fast@spam.example',
        'message' => 'Submitted instantly.',
        'my_name' => '',
        'valid_from' => encrypt(now()->addSeconds(30)->timestamp),
    ]);

    $tooFast->assertOk();
    expect($tooFast->getContent())->toBe('');
    $this->assertDatabaseCount('inquiries', 0);
    Mail::assertNothingSent();
});

it('throttles the 6th submission within 10 minutes per IP with Arabic 429 feedback', function (): void {
    Mail::fake();
    config(['inquiries.notify_email' => '']);

    $payload = [
        'name' => 'قارئ متكرر',
        'email' => 'reader@example.com',
        'message' => 'رسالة اختبار لحد التكرار.',
    ];

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
            ->post('/contact', $payload)
            ->assertRedirect('/contact');
    }

    $this->assertDatabaseCount('inquiries', 5);

    $throttled = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
        ->post('/contact', $payload);

    $throttled
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertSee('تم تجاوز الحد المسموح', false);

    $this->assertDatabaseCount('inquiries', 5);

    // A different visitor IP is still allowed.
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
        ->post('/contact', $payload)
        ->assertRedirect('/contact');

    $this->assertDatabaseCount('inquiries', 6);
});

it('keeps the inquiry saved and returns success when SMTP notification throws an exception', function (): void {
    Log::spy();
    config(['inquiries.notify_email' => 'owner@example.com']);

    $failingMailer = new class
    {
        public function to(string $address): self
        {
            return $this;
        }

        public function send(object $mailable): void
        {
            throw new RuntimeException('SMTP connection refused');
        }
    };

    $mailFactory = Mockery::mock(MailFactory::class);
    $mailFactory->shouldReceive('mailer')
        ->once()
        ->andReturn($failingMailer);
    $this->app->instance(MailFactory::class, $mailFactory);

    $response = $this->post('/contact', [
        'name' => 'خالد اليماني',
        'email' => 'khaled@example.com',
        'message' => 'رسالة مهمة يجب ألا تضيع عند تعطل البريد.',
    ]);

    $response
        ->assertRedirect('/contact')
        ->assertSessionHas('inquiry_sent', true);

    $this->assertDatabaseCount('inquiries', 1);
    $this->assertDatabaseHas('inquiries', [
        'sender_name' => 'خالد اليماني',
        'sender_email' => 'khaled@example.com',
        'message' => 'رسالة مهمة يجب ألا تضيع عند تعطل البريد.',
    ]);

    Log::shouldHaveReceived('error')
        ->once()
        ->withArgs(fn (string $message, array $context): bool => str_contains($message, 'inquiry notification')
            && isset($context['inquiry_id'], $context['exception'])
            && $context['exception'] instanceof RuntimeException);
});

it('round-trips an Inquiry aggregate through EloquentInquiryRepository', function (): void {
    /** @var InquiryRepository $repository */
    $repository = $this->app->make(InquiryRepository::class);

    $id = InquiryId::generate();
    $submittedAt = new DateTimeImmutable('2026-12-28 19:45:00');
    $ipHash = hash('sha256', '192.0.2.55');

    $inquiry = Inquiry::submit(
        id: $id,
        senderName: SenderName::fromString('فاطمة العبدلي'),
        senderEmail: SenderEmail::fromString('fatima@example.com'),
        message: InquiryMessage::fromString('تحية طيبة وبعد.'),
        submittedAt: $submittedAt,
        ipHash: $ipHash,
    );

    $repository->save($inquiry);

    $loaded = $repository->findById($id);

    expect($loaded)->not->toBeNull();
    expect($loaded?->id()->equals($id))->toBeTrue();
    expect($loaded?->senderName()->value())->toBe('فاطمة العبدلي');
    expect($loaded?->senderEmail()->value())->toBe('fatima@example.com');
    expect($loaded?->message()->value())->toBe('تحية طيبة وبعد.');
    expect($loaded?->submittedAt()->format('Y-m-d H:i:s'))->toBe('2026-12-28 19:45:00');
    expect($loaded?->ipHash())->toBe($ipHash);
    expect($loaded?->pullDomainEvents())->toBe([]);
});
