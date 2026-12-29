<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Src\Archive\Application\ArticleSummaryView;
use Src\Archive\Application\ArticleView;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\CareerStatView;
use Src\Archive\Application\EditorialEssaySummaryView;
use Src\Archive\Application\EditorialEssayView;
use Src\Archive\Application\GalleryItemView;
use Src\Archive\Application\HomeHubCardView;
use Src\Archive\Application\HomePageView;
use Src\Archive\Application\InterviewView;
use Src\Archive\Application\PoetryLetterSummaryView;
use Src\Archive\Application\PoetryLetterView;
use Src\Archive\Application\PrivacyPolicyView;
use Src\Archive\Application\PublicationView;
use Src\Archive\Application\Redirect\LegacyRedirectMap;
use Src\Archive\Application\SitemapEntryView;
use Src\Archive\Application\WritingCardView;
use Src\Archive\Application\WritingsPageView;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Publication\PublicationType;
use Src\Archive\Infrastructure\Query\CachedArchiveCatalog;
use Src\Archive\Infrastructure\Query\CachedLegacyRedirectMapReader;
use Src\Archive\Infrastructure\Query\EloquentArchiveCatalog;
use Src\Archive\Infrastructure\Query\EloquentLegacyRedirectMapReader;

it('serves every cached archive view and redirect map after PHP serialization through the cache allowlist', function (): void {
    $this->artisan('archive:sync')->assertExitCode(0);

    /** @var list<class-string> $allowedClasses */
    $allowedClasses = config('cache.serializable_classes');
    expect($allowedClasses)->not->toBeEmpty();

    // ArrayStore with serialization enabled mirrors the database/file cache stores used in production.
    $cache = new CacheRepository(new ArrayStore(true, $allowedClasses));
    $catalog = new CachedArchiveCatalog(new EloquentArchiveCatalog, $cache);
    $redirectReader = new CachedLegacyRedirectMapReader(new EloquentLegacyRedirectMapReader, $cache);

    $homeFirst = $catalog->homePage();
    $homeSecond = $catalog->homePage();
    expect($homeSecond)->toBeInstanceOf(HomePageView::class)
        ->and($homeSecond->authorProfile)->toBeInstanceOf(AuthorProfileView::class)
        ->and($homeSecond->careerStats)->not->toBeEmpty()
        ->and($homeSecond->careerStats)->each->toBeInstanceOf(CareerStatView::class)
        ->and($homeSecond->hubCards)->not->toBeEmpty()
        ->and($homeSecond->hubCards)->each->toBeInstanceOf(HomeHubCardView::class)
        ->and($homeSecond->artworksCount)->toBe($homeFirst->artworksCount);

    $catalog->authorProfile();
    $profile = $catalog->authorProfile();
    expect($profile)->toBeInstanceOf(AuthorProfileView::class)
        ->and($profile?->careerStats)->each->toBeInstanceOf(CareerStatView::class);

    $catalog->privacyPolicy();
    $privacy = $catalog->privacyPolicy();
    expect($privacy)->toBeInstanceOf(PrivacyPolicyView::class);

    $catalog->books();
    $books = $catalog->books();
    expect($books)->not->toBeEmpty()
        ->and($books)->each->toBeInstanceOf(PublicationView::class)
        ->and($books[0]->type)->toBe(PublicationType::Book);

    $catalog->diwans();
    $diwans = $catalog->diwans();
    expect($diwans)->not->toBeEmpty()
        ->and($diwans)->each->toBeInstanceOf(PublicationView::class)
        ->and($diwans[0]->type)->toBe(PublicationType::Diwan);

    $bookSlug = $books[0]->slug;
    $catalog->publicationBySlug($bookSlug);
    $publication = $catalog->publicationBySlug($bookSlug);
    expect($publication)->toBeInstanceOf(PublicationView::class)
        ->and($publication?->type)->toBe(PublicationType::Book);

    $catalog->artworks();
    $artworks = $catalog->artworks();
    expect($artworks)->not->toBeEmpty()
        ->and($artworks)->each->toBeInstanceOf(GalleryItemView::class);

    $catalog->aiPortraits();
    $portraits = $catalog->aiPortraits();
    expect($portraits)->not->toBeEmpty()
        ->and($portraits)->each->toBeInstanceOf(GalleryItemView::class);

    $catalog->interviews();
    $interviews = $catalog->interviews();
    expect($interviews)->not->toBeEmpty()
        ->and($interviews)->each->toBeInstanceOf(InterviewView::class);

    $catalog->articles();
    $articles = $catalog->articles();
    expect($articles)->not->toBeEmpty()
        ->and($articles)->each->toBeInstanceOf(ArticleSummaryView::class);

    $articleSlug = $articles[0]->slug;
    $catalog->articleBySlug($articleSlug);
    $article = $catalog->articleBySlug($articleSlug);
    expect($article)->toBeInstanceOf(ArticleView::class)
        ->and($article?->slug)->toBe($articleSlug);

    $catalog->writingsPage(1, 12);
    $writings = $catalog->writingsPage(1, 12);
    expect($writings)->toBeInstanceOf(WritingsPageView::class)
        ->and($writings->items)->not->toBeEmpty()
        ->and($writings->items)->each->toBeInstanceOf(WritingCardView::class);

    $catalog->poetryLetters();
    $letters = $catalog->poetryLetters();
    expect($letters)->not->toBeEmpty()
        ->and($letters)->each->toBeInstanceOf(PoetryLetterSummaryView::class);

    $letterSlug = $letters[0]->slug;
    $catalog->poetryLetterBySlug($letterSlug);
    $letter = $catalog->poetryLetterBySlug($letterSlug);
    expect($letter)->toBeInstanceOf(PoetryLetterView::class)
        ->and($letter?->slug)->toBe($letterSlug);

    $catalog->editorialEssays();
    $essays = $catalog->editorialEssays();
    expect($essays)->not->toBeEmpty()
        ->and($essays)->each->toBeInstanceOf(EditorialEssaySummaryView::class)
        ->and($essays[0]->contextualHub)->toBeInstanceOf(EditorialEssayHub::class);

    $catalog->editorialEssaysForHub(EditorialEssayHub::Diwans);
    $hubEssays = $catalog->editorialEssaysForHub(EditorialEssayHub::Diwans);
    expect($hubEssays)->not->toBeEmpty()
        ->and($hubEssays)->each->toBeInstanceOf(EditorialEssaySummaryView::class)
        ->and($hubEssays[0]->contextualHub)->toBe(EditorialEssayHub::Diwans);

    $essaySlug = $essays[0]->slug;
    $catalog->editorialEssayBySlug($essaySlug);
    $essay = $catalog->editorialEssayBySlug($essaySlug);
    expect($essay)->toBeInstanceOf(EditorialEssayView::class)
        ->and($essay?->contextualHub)->toBeInstanceOf(EditorialEssayHub::class);

    $catalog->sitemapEntries();
    $sitemap = $catalog->sitemapEntries();
    expect($sitemap)->not->toBeEmpty()
        ->and($sitemap)->each->toBeInstanceOf(SitemapEntryView::class);

    $redirectFirst = $redirectReader->read();
    $redirectSecond = $redirectReader->read();
    expect($redirectSecond)->toBeInstanceOf(LegacyRedirectMap::class)
        ->and($redirectSecond->normalizedSlugTargets)->toBe($redirectFirst->normalizedSlugTargets)
        ->and($redirectSecond->normalizedPdfSlugs)->toBe($redirectFirst->normalizedPdfSlugs);
});

it('serves consecutive HTTP requests cleanly when backed by the database cache store', function (): void {
    $this->artisan('archive:sync')->assertExitCode(0);

    config(['cache.default' => 'database']);
    Cache::forgetDriver('database');

    $this->get('/')->assertOk();
    $this->get('/')->assertOk();
    $this->get('/books')->assertOk();
    $this->get('/books')->assertOk();
    $this->get('/diwans')->assertOk();
    $this->get('/diwans')->assertOk();
    $this->get('/page.php?slug=Books')->assertRedirect('/books');
    $this->get('/page.php?slug=Books')->assertRedirect('/books');
});
