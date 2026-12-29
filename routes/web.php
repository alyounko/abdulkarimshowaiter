<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Archive\Infrastructure\Http\Controller\AuthorProfileController;
use Src\Archive\Infrastructure\Http\Controller\BooksController;
use Src\Archive\Infrastructure\Http\Controller\DiwansController;
use Src\Archive\Infrastructure\Http\Controller\PrivacyPolicyController;

Route::view('/', 'pages.shell')->name('home');
Route::get('/about', AuthorProfileController::class)->name('archive.about');
Route::get('/books', BooksController::class)->name('archive.books');
Route::get('/diwans', DiwansController::class)->name('archive.diwans');
Route::get('/privacy', PrivacyPolicyController::class)->name('archive.privacy');
