<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

use DateTimeImmutable;

interface InquiryEvent
{
    public function occurredAt(): DateTimeImmutable;
}
