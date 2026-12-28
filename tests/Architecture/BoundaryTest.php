<?php

declare(strict_types=1);

arch('all source code uses strict types')
    ->expect(['Src', 'App', 'Database'])
    ->toUseStrictTypes();

arch('no debugging helpers remain in application or source code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('domain and application layers do not rely on global Laravel helper functions')
    ->expect(['env', 'config', 'request', 'session', 'auth', 'app', 'resolve', 'view', 'redirect', 'route', 'url', 'asset', 'cache', 'logger'])
    ->not->toBeUsedIn([
        'Src\Archive\Domain',
        'Src\Archive\Application',
        'Src\Inquiries\Domain',
        'Src\Inquiries\Application',
    ]);

arch('Archive domain is pure PHP with zero framework or outer-layer dependencies')
    ->expect('Src\Archive\Domain')
    ->not->toUse([
        'Illuminate',
        'Laravel',
        'Livewire',
        'App',
        'Spatie',
        'Symfony',
        'Src\Archive\Application',
        'Src\Archive\Infrastructure',
        'Src\Inquiries',
    ]);

arch('Archive application layer is pure PHP and depends only on domain and ports')
    ->expect('Src\Archive\Application')
    ->not->toUse([
        'Illuminate',
        'Laravel',
        'Livewire',
        'App',
        'Spatie',
        'Symfony',
        'Src\Archive\Infrastructure',
        'Src\Inquiries',
    ]);

arch('Inquiries domain is pure PHP with zero framework or outer-layer dependencies')
    ->expect('Src\Inquiries\Domain')
    ->not->toUse([
        'Illuminate',
        'Laravel',
        'Livewire',
        'App',
        'Spatie',
        'Symfony',
        'Src\Inquiries\Application',
        'Src\Inquiries\Infrastructure',
        'Src\Archive',
    ]);

arch('Inquiries application layer is pure PHP and depends only on domain and ports')
    ->expect('Src\Inquiries\Application')
    ->not->toUse([
        'Illuminate',
        'Laravel',
        'Livewire',
        'App',
        'Spatie',
        'Symfony',
        'Src\Inquiries\Infrastructure',
        'Src\Archive',
    ]);

arch('Archive context is isolated from Inquiries (Separate Ways)')
    ->expect('Src\Archive')
    ->not->toUse('Src\Inquiries');

arch('Inquiries context is isolated from Archive (Separate Ways)')
    ->expect('Src\Inquiries')
    ->not->toUse('Src\Archive');
