<?php

declare(strict_types=1);

$proxies = env('TRUSTED_PROXIES');

return [
    'proxies' => is_string($proxies) && trim($proxies) !== '' ? trim($proxies) : null,
];
