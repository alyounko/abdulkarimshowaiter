<?php

declare(strict_types=1);

namespace Src\Inquiries\Domain;

interface InquiryRepository
{
    public function save(Inquiry $inquiry): void;

    public function findById(InquiryId $id): ?Inquiry;
}
