<?php

declare(strict_types=1);

use App\Http\Middleware\ResolveViewMode;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Src\Archive\Infrastructure\Http\Controller\AiPortraitsGalleryController;
use Src\Archive\Infrastructure\Http\Controller\ArchiveSearchController;
use Src\Archive\Infrastructure\Http\Controller\ArticleShowController;
use Src\Archive\Infrastructure\Http\Controller\ArticlesIndexController;
use Src\Archive\Infrastructure\Http\Controller\ArtworksGalleryController;
use Src\Archive\Infrastructure\Http\Controller\AuthorProfileController;
use Src\Archive\Infrastructure\Http\Controller\BooksController;
use Src\Archive\Infrastructure\Http\Controller\DiwansController;
use Src\Archive\Infrastructure\Http\Controller\EditorialEssayController;
use Src\Archive\Infrastructure\Http\Controller\HomeController;
use Src\Archive\Infrastructure\Http\Controller\InterviewsController;
use Src\Archive\Infrastructure\Http\Controller\LegacyRedirectController;
use Src\Archive\Infrastructure\Http\Controller\LegacyWritingsFeedApiController;
use Src\Archive\Infrastructure\Http\Controller\LiteratureHubController;
use Src\Archive\Infrastructure\Http\Controller\LlmsFullTxtController;
use Src\Archive\Infrastructure\Http\Controller\LlmsTxtController;
use Src\Archive\Infrastructure\Http\Controller\PoetryAnthologyController;
use Src\Archive\Infrastructure\Http\Controller\PoetryLetterController;
use Src\Archive\Infrastructure\Http\Controller\PrivacyPolicyController;
use Src\Archive\Infrastructure\Http\Controller\PublicationDownloadController;
use Src\Archive\Infrastructure\Http\Controller\PublicationReaderController;
use Src\Archive\Infrastructure\Http\Controller\RobotsController;
use Src\Archive\Infrastructure\Http\Controller\SitemapController;
use Src\Archive\Infrastructure\Http\Controller\WritingsFeedApiController;

Route::get('/', HomeController::class)->name('archive.home');
Route::get('/about', AuthorProfileController::class)->name('archive.about');
Route::get('/literature', LiteratureHubController::class)->name('archive.literature');
Route::get('/articles', ArticlesIndexController::class)->name('archive.articles.index');
Route::get('/articles/{slug}', ArticleShowController::class)
    ->where('slug', '[a-z0-9-]+')
    ->name('archive.articles.show');
Route::get('/books', BooksController::class)->name('archive.books');
Route::get('/diwans', DiwansController::class)->name('archive.diwans');
Route::get('/poems', PoetryAnthologyController::class)->name('archive.poems.index');
Route::get('/poems/{letter}', PoetryLetterController::class)
    ->where('letter', '[a-z0-9-]+')
    ->name('archive.poems.show');
Route::get('/publications/{slug}/read', PublicationReaderController::class)
    ->where('slug', '[a-z0-9-]+')
    ->name('archive.publications.read');
Route::get('/publications/{slug}/download', PublicationDownloadController::class)
    ->where('slug', '[a-z0-9-]+')
    ->name('archive.publications.download');
Route::get('/interviews', InterviewsController::class)->name('archive.interviews');
Route::get('/privacy', PrivacyPolicyController::class)->name('archive.privacy');
Route::get('/artworks', ArtworksGalleryController::class)->name('archive.artworks');
Route::get('/ai-portraits', AiPortraitsGalleryController::class)->name('archive.ai_portraits');
Route::get('/essays/{slug}', EditorialEssayController::class)
    ->where('slug', '[a-z0-9-]+')
    ->name('archive.essays.show');

$statelessJsonExcludedMiddleware = [
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
    ResolveViewMode::class,
];

Route::get('/api/search', ArchiveSearchController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.api.search');

Route::get('/search.php', ArchiveSearchController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.legacy.search');

Route::get('/api/articles', WritingsFeedApiController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.api.articles');

Route::get('/api.php', LegacyWritingsFeedApiController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.api.legacy_articles');

Route::get('/sitemap.xml', SitemapController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.sitemap');

Route::get('/robots.txt', RobotsController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.robots');

Route::get('/llms.txt', LlmsTxtController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.llms');

Route::get('/llms-full.txt', LlmsFullTxtController::class)
    ->withoutMiddleware($statelessJsonExcludedMiddleware)
    ->name('archive.llms_full');

Route::get('/index.php', [LegacyRedirectController::class, 'index'])
    ->name('archive.legacy.index');
Route::get('/page.php', [LegacyRedirectController::class, 'page'])
    ->name('archive.legacy.page');
Route::get('/pdf-reader.php', [LegacyRedirectController::class, 'pdfReader'])
    ->name('archive.legacy.pdf_reader');
Route::get('/download.php', [LegacyRedirectController::class, 'pdfDownload'])
    ->name('archive.legacy.pdf_download');

Route::fallback([LegacyRedirectController::class, 'fallback'])
    ->name('archive.legacy.fallback');
