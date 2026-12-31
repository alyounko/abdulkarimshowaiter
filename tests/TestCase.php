<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Vite;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Keep feature tests deterministic against public/build/manifest.json
        // even when a local `npm run dev` server has created public/hot.
        Vite::useHotFile(storage_path('framework/testing/vite.hot'));
    }
}
