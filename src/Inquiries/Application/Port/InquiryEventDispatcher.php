<?php

declare(strict_types=1);

namespace Src\Inquiries\Application\Port;

use Src\Inquiries\Domain\InquiryEvent;

interface InquiryEventDispatcher
{
    public function dispatch(InquiryEvent ...$events): void;
}
