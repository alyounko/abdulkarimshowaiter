<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class PrivacyPolicyView
{
    public function __construct(
        public string $title,
        public string $subtitle,
        public string $description,
        public string $bodyHtml,
        public string $plainText,
    ) {}
}
