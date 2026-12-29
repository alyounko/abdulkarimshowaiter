<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Site Administration Notification Email
    |--------------------------------------------------------------------------
    |
    | When configured, every saved Inquiry triggers a best-effort synchronous
    | email notification to this address. Leave empty to store Inquiries in
    | the database without sending notifications.
    |
    */
    'notify_email' => env('INQUIRY_NOTIFY_EMAIL', env('INQUIRIES_NOTIFY_EMAIL')),

    /*
    |--------------------------------------------------------------------------
    | Submission Guard Rate Limit
    |--------------------------------------------------------------------------
    |
    | Maximum number of contact form submissions allowed per visitor IP within
    | the decay window (defaults to 5 submissions per 10 minutes / 600 seconds).
    |
    */
    'rate_limit' => [
        'max_attempts' => (int) env('INQUIRIES_RATE_LIMIT', 5),
        'decay_seconds' => (int) env('INQUIRIES_RATE_DECAY', 600),
    ],
];
