<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;
use Src\Inquiries\Infrastructure\Http\Controllers\ContactController;

Route::middleware('web')->group(function (): void {
    Route::get('/contact', [ContactController::class, 'show'])
        ->name('contact.show');

    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware([ProtectAgainstSpam::class, 'throttle:inquiries'])
        ->name('contact.submit');
});
