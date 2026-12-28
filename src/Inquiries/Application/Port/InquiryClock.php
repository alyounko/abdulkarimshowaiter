<?php

declare(strict_types=1);

namespace Src\Inquiries\Application\Port;

use DateTimeImmutable;

interface InquiryClock
{
    public function now(): DateTimeImmutable;
}
