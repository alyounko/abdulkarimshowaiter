<?php

declare(strict_types=1);

namespace Src\Inquiries\Application\SubmitInquiry;

use Src\Inquiries\Domain\InquiryId;

interface SubmitInquiry
{
    public function handle(SubmitInquiryCommand $command): InquiryId;
}
