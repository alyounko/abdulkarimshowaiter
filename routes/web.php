<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Archive\Infrastructure\Http\Controller\AuthorProfileController;
use Src\Archive\Infrastructure\Http\Controller\InterviewsController;
use Src\Archive\Infrastructure\Http\Controller\PrivacyPolicyController;

Route::view('/', 'pages.shell')->name('home');
Route::get('/about', AuthorProfileController::class)->name('archive.about');
Route::get('/interviews', InterviewsController::class)->name('archive.interviews');
Route::get('/privacy', PrivacyPolicyController::class)->name('archive.privacy');
