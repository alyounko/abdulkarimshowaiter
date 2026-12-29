<?php

declare(strict_types=1);

use Src\Inquiries\Application\Port\InquiryClock;
use Src\Inquiries\Application\Port\InquiryEventDispatcher;
use Src\Inquiries\Application\SubmitInquiry\SubmitInquiryCommand;
use Src\Inquiries\Application\SubmitInquiry\SubmitInquiryHandler;
use Src\Inquiries\Domain\Inquiry;
use Src\Inquiries\Domain\InquiryEvent;
use Src\Inquiries\Domain\InquiryId;
use Src\Inquiries\Domain\InquiryReceived;
use Src\Inquiries\Domain\InquiryRepository;
use Src\Inquiries\Domain\InvalidInquiryValue;

it('persists a valid inquiry before dispatching InquiryReceived', function (): void {
    $now = new DateTimeImmutable('2026-12-28T21:15:00+00:00');
    $repository = new class implements InquiryRepository
    {
        /** @var array<string, Inquiry> */
        public array $saved = [];

        public function save(Inquiry $inquiry): void
        {
            $this->saved[$inquiry->id()->value()] = $inquiry;
        }

        public function findById(InquiryId $id): ?Inquiry
        {
            return $this->saved[$id->value()] ?? null;
        }
    };

    $clock = new class($now) implements InquiryClock
    {
        public function __construct(private readonly DateTimeImmutable $now) {}

        public function now(): DateTimeImmutable
        {
            return $this->now;
        }
    };

    $wasPersistedBeforeDispatch = false;
    $dispatcher = new class($repository, $wasPersistedBeforeDispatch) implements InquiryEventDispatcher
    {
        /** @var list<InquiryEvent> */
        public array $dispatched = [];

        public function __construct(
            private readonly InquiryRepository $repository,
            private bool &$wasPersistedBeforeDispatch,
        ) {}

        public function dispatch(InquiryEvent ...$events): void
        {
            foreach ($events as $event) {
                if ($event instanceof InquiryReceived) {
                    $this->wasPersistedBeforeDispatch = $this->repository->findById($event->inquiryId) !== null;
                }
                $this->dispatched[] = $event;
            }
        }
    };

    $handler = new SubmitInquiryHandler($repository, $clock, $dispatcher);

    $id = $handler->handle(new SubmitInquiryCommand(
        senderName: '  د. أحمد  المنصور  ',
        senderEmail: '  AHMED@Example.COM ',
        message: "  رسالة تجريبية\r\nالسطر الثاني  ",
        ipHash: hash('sha256', '198.51.100.7'),
    ));

    $saved = $repository->findById($id);
    expect($saved)->not->toBeNull();
    expect($saved?->senderName()->value())->toBe('د. أحمد المنصور');
    expect($saved?->senderEmail()->value())->toBe('ahmed@example.com');
    expect($saved?->message()->value())->toBe("رسالة تجريبية\nالسطر الثاني");
    expect($saved?->submittedAt())->toEqual($now);
    expect($saved?->ipHash())->toBe(hash('sha256', '198.51.100.7'));

    expect($wasPersistedBeforeDispatch)->toBeTrue();
    expect($dispatcher->dispatched)->toHaveCount(1);
    expect($dispatcher->dispatched[0])->toBeInstanceOf(InquiryReceived::class);
    /** @var InquiryReceived $received */
    $received = $dispatcher->dispatched[0];
    expect($received->inquiryId->equals($id))->toBeTrue();
});

it('rejects invalid input without persisting or dispatching events', function (string $name, string $email, string $message, string $expectedField): void {
    $repository = new class implements InquiryRepository
    {
        public int $saveCount = 0;

        public function save(Inquiry $inquiry): void
        {
            $this->saveCount++;
        }

        public function findById(InquiryId $id): ?Inquiry
        {
            return null;
        }
    };

    $clock = new class implements InquiryClock
    {
        public function now(): DateTimeImmutable
        {
            return new DateTimeImmutable('2026-12-28T21:15:00+00:00');
        }
    };

    $dispatcher = new class implements InquiryEventDispatcher
    {
        /** @var list<InquiryEvent> */
        public array $dispatched = [];

        public function dispatch(InquiryEvent ...$events): void
        {
            array_push($this->dispatched, ...$events);
        }
    };

    $handler = new SubmitInquiryHandler($repository, $clock, $dispatcher);

    try {
        $handler->handle(new SubmitInquiryCommand(
            senderName: $name,
            senderEmail: $email,
            message: $message,
        ));
        test()->fail('Expected InvalidInquiryValue to be thrown.');
    } catch (InvalidInquiryValue $exception) {
        expect($exception->field)->toBe($expectedField);
    }

    expect($repository->saveCount)->toBe(0);
    expect($dispatcher->dispatched)->toBe([]);
})->with([
    'empty name' => ['   ', 'visitor@example.com', 'رسالة', 'name'],
    'invalid email' => ['زائر', 'not-an-email', 'رسالة', 'email'],
    'empty message' => ['زائر', 'visitor@example.com', " \n ", 'message'],
]);
