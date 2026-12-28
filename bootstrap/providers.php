<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Src\Archive\Infrastructure\ArchiveServiceProvider;
use Src\Inquiries\Infrastructure\InquiriesServiceProvider;

return [
    AppServiceProvider::class,
    ArchiveServiceProvider::class,
    InquiriesServiceProvider::class,
];
