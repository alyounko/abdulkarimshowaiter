<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure\Clock;

use DateTimeImmutable;
use Src\Inquiries\Application\Port\InquiryClock;

final class SystemInquiryClock implements InquiryClock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }
}
