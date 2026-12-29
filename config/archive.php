<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Legacy WordPress SQLite Import Source
    |--------------------------------------------------------------------------
    |
    | Default path to the legacy database.sqlite archive used by
    | `php artisan archive:import-legacy`. Override with LEGACY_SQLITE_PATH
    | when importing from a local workstation backup.
    |
    */
    'legacy_sqlite_path' => env('LEGACY_SQLITE_PATH', base_path('database.sqlite')),

    /*
    |--------------------------------------------------------------------------
    | Legacy Media Source Root
    |--------------------------------------------------------------------------
    |
    | Optional root directory containing legacy WordPress uploads (`2025/02/`)
    | when re-extracting publications during `php artisan archive:import-legacy`.
    |
    */
    'legacy_media_root' => env('LEGACY_MEDIA_ROOT'),
];
