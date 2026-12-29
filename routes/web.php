<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Archive\Infrastructure\Http\Controller\AiPortraitsGalleryController;
use Src\Archive\Infrastructure\Http\Controller\ArtworksGalleryController;
use Src\Archive\Infrastructure\Http\Controller\AuthorProfileController;
use Src\Archive\Infrastructure\Http\Controller\BooksController;
use Src\Archive\Infrastructure\Http\Controller\DiwansController;
use Src\Archive\Infrastructure\Http\Controller\EditorialEssayController;
use Src\Archive\Infrastructure\Http\Controller\InterviewsController;
use Src\Archive\Infrastructure\Http\Controller\LiteratureHubController;
use Src\Archive\Infrastructure\Http\Controller\PrivacyPolicyController;

Route::view('/', 'pages.shell')->name('home');
Route::get('/about', AuthorProfileController::class)->name('archive.about');
Route::get('/literature', LiteratureHubController::class)->name('archive.literature');
Route::get('/books', BooksController::class)->name('archive.books');
Route::get('/diwans', DiwansController::class)->name('archive.diwans');
Route::get('/interviews', InterviewsController::class)->name('archive.interviews');
Route::get('/privacy', PrivacyPolicyController::class)->name('archive.privacy');
Route::get('/artworks', ArtworksGalleryController::class)->name('archive.artworks');
Route::get('/ai-portraits', AiPortraitsGalleryController::class)->name('archive.ai_portraits');
Route::get('/essays/{slug}', EditorialEssayController::class)->name('archive.essays.show');
