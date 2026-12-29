<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Events;

use Illuminate\Contracts\Events\Dispatcher;
use Src\Inquiries\Application\Port\InquiryEventDispatcher;
use Src\Inquiries\Domain\InquiryEvent;

final readonly class LaravelInquiryEventDispatcher implements InquiryEventDispatcher
{
    public function __construct(
        private Dispatcher $dispatcher,
    ) {}

    public function dispatch(InquiryEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->dispatcher->dispatch($event);
        }
    }
}
