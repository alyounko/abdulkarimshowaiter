<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Src\Archive\Application\ArchiveCatalog;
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
use Src\Archive\Application\SitemapEntryView;
use Src\Archive\Application\WritingCardView;
use Src\Archive\Application\WritingsPageView;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Publication\PublicationType;
use Src\Archive\Infrastructure\Query\CachedArchiveCatalog;

it('caches hits, misses, publications, gallery collections, interviews, and editorial essays and invalidates all entries via one monotonic version key', function (): void {
    $cache = new Repository(new ArrayStore);

    $inner = new class implements ArchiveCatalog
    {
        public int $authorCalls = 0;

        public int $privacyCalls = 0;

        public int $booksCalls = 0;

        public int $diwansCalls = 0;

        public int $publicationSlugCalls = 0;

        public int $artworksCalls = 0;

        public int $aiPortraitsCalls = 0;

        public int $interviewsCalls = 0;

        public int $articlesCalls = 0;

        public int $articleSlugCalls = 0;

        public int $writingsPageCalls = 0;

        public int $poetryLettersCalls = 0;

        public int $poetryLetterSlugCalls = 0;

        public int $editorialEssaysCalls = 0;

        public int $editorialEssaysForHubCalls = 0;

        public int $editorialEssaySlugCalls = 0;

        public int $homePageCalls = 0;

        public int $sitemapEntriesCalls = 0;

        public ?AuthorProfileView $author = null;

        public ?PrivacyPolicyView $policy = null;

        /** @var list<PublicationView> */
        public array $books = [];

        /** @var list<PublicationView> */
        public array $diwans = [];

        public ?PublicationView $bySlug = null;

        /** @var list<GalleryItemView> */
        public array $artworks = [];

        /** @var list<GalleryItemView> */
        public array $aiPortraits = [];

        /** @var list<InterviewView> */
        public array $interviews = [];

        /** @var list<ArticleSummaryView> */
        public array $articles = [];

        public ?ArticleView $articleBySlug = null;

        /** @var array<int, WritingsPageView> */
        public array $writingsPages = [];

        /** @var list<PoetryLetterSummaryView> */
        public array $poetryLetters = [];

        public ?PoetryLetterView $poetryLetterBySlug = null;

        /** @var list<EditorialEssaySummaryView> */
        public array $editorialEssays = [];

        public ?EditorialEssayView $essayBySlug = null;

        public ?HomePageView $homePage = null;

        /** @var list<SitemapEntryView> */
        public array $sitemapEntries = [];

        public function authorProfile(): ?AuthorProfileView
        {
            $this->authorCalls++;

            return $this->author;
        }

        public function privacyPolicy(): ?PrivacyPolicyView
        {
            $this->privacyCalls++;

            return $this->policy;
        }

        public function books(): array
        {
            $this->booksCalls++;

            return $this->books;
        }

        public function diwans(): array
        {
            $this->diwansCalls++;

            return $this->diwans;
        }

        public function publicationBySlug(string $slug): ?PublicationView
        {
            $this->publicationSlugCalls++;

            return $this->bySlug !== null && $this->bySlug->slug === $slug ? $this->bySlug : null;
        }

        public function artworks(): array
        {
            $this->artworksCalls++;

            return $this->artworks;
        }

        public function aiPortraits(): array
        {
            $this->aiPortraitsCalls++;

            return $this->aiPortraits;
        }

        public function interviews(): array
        {
            $this->interviewsCalls++;

            return $this->interviews;
        }

        public function articles(): array
        {
            $this->articlesCalls++;

            return $this->articles;
        }

        public function articleBySlug(string $slug): ?ArticleView
        {
            $this->articleSlugCalls++;

            return $this->articleBySlug !== null && $this->articleBySlug->slug === $slug ? $this->articleBySlug : null;
        }

        public function writingsPage(int $page, int $perPage = 12): WritingsPageView
        {
            $this->writingsPageCalls++;
            $normalizedPage = max(1, $page);

            return $this->writingsPages[$normalizedPage] ?? new WritingsPageView(
                items: [],
                page: $normalizedPage,
                perPage: max(1, $perPage),
                total: 0,
                hasMore: false,
            );
        }

        public function poetryLetters(): array
        {
            $this->poetryLettersCalls++;

            return $this->poetryLetters;
        }

        public function poetryLetterBySlug(string $slug): ?PoetryLetterView
        {
            $this->poetryLetterSlugCalls++;

            return $this->poetryLetterBySlug !== null && $this->poetryLetterBySlug->slug === $slug
                ? $this->poetryLetterBySlug
                : null;
        }

        public function editorialEssays(): array
        {
            $this->editorialEssaysCalls++;

            return $this->editorialEssays;
        }

        public function editorialEssaysForHub(EditorialEssayHub $hub): array
        {
            $this->editorialEssaysForHubCalls++;

            return array_values(array_filter(
                $this->editorialEssays,
                static fn (EditorialEssaySummaryView $essay): bool => $essay->contextualHub === $hub,
            ));
        }

        public function editorialEssayBySlug(string $slug): ?EditorialEssayView
        {
            $this->editorialEssaySlugCalls++;

            return $this->essayBySlug !== null && $this->essayBySlug->slug === $slug ? $this->essayBySlug : null;
        }

        public function homePage(): HomePageView
        {
            $this->homePageCalls++;

            return $this->homePage ?? new HomePageView(
                authorProfile: null,
                artworksCount: 0,
                writingsCount: 0,
                careerStats: [],
                hubCards: [],
            );
        }

        public function sitemapEntries(): array
        {
            $this->sitemapEntriesCalls++;

            return $this->sitemapEntries;
        }
    };

    $catalog = new CachedArchiveCatalog($inner, $cache);

    // Misses and empty collections are cached so repeated reads do not hit the database
    expect($catalog->authorProfile())->toBeNull()
        ->and($catalog->authorProfile())->toBeNull()
        ->and($inner->authorCalls)->toBe(1);

    expect($catalog->privacyPolicy())->toBeNull()
        ->and($catalog->privacyPolicy())->toBeNull()
        ->and($inner->privacyCalls)->toBe(1);

    expect($catalog->books())->toBe([])
        ->and($catalog->books())->toBe([])
        ->and($inner->booksCalls)->toBe(1);

    expect($catalog->diwans())->toBe([])
        ->and($catalog->diwans())->toBe([])
        ->and($inner->diwansCalls)->toBe(1);

    // Unknown publication slug misses must NOT be cached to prevent cache flooding
    expect($catalog->publicationBySlug('mahrajan-al-huruf'))->toBeNull()
        ->and($catalog->publicationBySlug('mahrajan-al-huruf'))->toBeNull()
        ->and($inner->publicationSlugCalls)->toBe(2)
        ->and($cache->has('archive.s1.v1.publications.slug.'.hash('sha256', 'mahrajan-al-huruf')))->toBeFalse();

    expect($catalog->artworks())->toBe([])
        ->and($catalog->artworks())->toBe([])
        ->and($inner->artworksCalls)->toBe(1);

    expect($catalog->aiPortraits())->toBe([])
        ->and($catalog->aiPortraits())->toBe([])
        ->and($inner->aiPortraitsCalls)->toBe(1);

    expect($catalog->interviews())->toBe([])
        ->and($catalog->interviews())->toBe([])
        ->and($inner->interviewsCalls)->toBe(1);

    expect($catalog->articles())->toBe([])
        ->and($catalog->articles())->toBe([])
        ->and($inner->articlesCalls)->toBe(1);

    // Unknown article slug misses must NOT be cached to prevent cache flooding
    expect($catalog->articleBySlug('non-existent-slug'))->toBeNull()
        ->and($catalog->articleBySlug('non-existent-slug'))->toBeNull()
        ->and($inner->articleSlugCalls)->toBe(2);

    // Empty page 1 is cached, while out-of-range empty pages are not cached
    expect($catalog->writingsPage(1)->items)->toBe([])
        ->and($catalog->writingsPage(1)->items)->toBe([])
        ->and($inner->writingsPageCalls)->toBe(1);

    expect($catalog->writingsPage(99)->items)->toBe([])
        ->and($catalog->writingsPage(99)->items)->toBe([])
        ->and($inner->writingsPageCalls)->toBe(3);

    expect($catalog->poetryLetters())->toBe([])
        ->and($catalog->poetryLetters())->toBe([])
        ->and($inner->poetryLettersCalls)->toBe(1);

    // Unknown Poetry Letter slugs must NOT be cached to prevent cache pollution
    expect($catalog->poetryLetterBySlug('alif'))->toBeNull()
        ->and($catalog->poetryLetterBySlug('alif'))->toBeNull()
        ->and($inner->poetryLetterSlugCalls)->toBe(2);

    expect($catalog->editorialEssays())->toBe([])
        ->and($catalog->editorialEssays())->toBe([])
        ->and($inner->editorialEssaysCalls)->toBe(1);

    expect($catalog->editorialEssaysForHub(EditorialEssayHub::Diwans))->toBe([])
        ->and($catalog->editorialEssaysForHub(EditorialEssayHub::Diwans))->toBe([])
        ->and($inner->editorialEssaysForHubCalls)->toBe(1);

    // Unknown editorial essay slug misses must NOT be cached to prevent cache flooding
    expect($catalog->editorialEssayBySlug('taqdimat'))->toBeNull()
        ->and($catalog->editorialEssayBySlug('taqdimat'))->toBeNull()
        ->and($inner->editorialEssaySlugCalls)->toBe(2)
        ->and($cache->has('archive.s1.v1.editorial_essays.slug.'.hash('sha256', 'taqdimat')))->toBeFalse();

    expect($catalog->homePage()->artworksCount)->toBe(0)
        ->and($catalog->homePage()->artworksCount)->toBe(0)
        ->and($inner->homePageCalls)->toBe(1);

    expect($catalog->sitemapEntries())->toBe([])
        ->and($catalog->sitemapEntries())->toBe([])
        ->and($inner->sitemapEntriesCalls)->toBe(1);

    // Populate inner source and invalidate version key
    $inner->author = new AuthorProfileView(
        fullName: 'د. عبد الكريم الشويطر',
        heroTitle: 'نبذة عن الدكتور',
        heroSubtitle: 'السيرة الذاتية',
        birthDate: '١٩٥٠/٧/٢٤',
        socialStatus: 'متزوج',
        biographyParagraphs: ['سيرة'],
        portraitFallbackPath: '/media/archive/author-portrait.png',
        portraitWebpPath: '/media/archive/author-portrait.webp',
        portraitAlt: 'صورة',
        curatedQuotes: ['اقتباس'],
        careerStats: [new CareerStatView('عاماً', 40, 'fas fa-pen-nib')],
    );

    $inner->policy = new PrivacyPolicyView(
        title: 'سياسة الخصوصية',
        subtitle: 'نحن نحمي معلوماتك الشخصية',
        description: 'وصف',
        bodyHtml: '<p>مقدمة</p>',
        plainText: 'مقدمة',
    );

    $book = new PublicationView(
        slug: 'mahrajan-al-huruf',
        type: PublicationType::Book,
        title: 'مهرجان الحروف',
        coverPath: '/media/publications/mahrajan-al-huruf-cover.png',
        coverWebpPath: '/media/publications/mahrajan-al-huruf-cover.webp',
        coverWidth: 752,
        coverHeight: 1080,
        isLandscapeCover: false,
        pdfPath: '/media/publications/mahrajan-al-huruf.pdf',
        pdfSizeBytes: 1762864,
        legacyPdfPath: '2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf',
        sortOrder: 1,
    );

    $diwan = new PublicationView(
        slug: 'hiwariyah-shiriyah',
        type: PublicationType::Diwan,
        title: 'حوارية شعرية',
        coverPath: '/media/publications/hiwariyah-shiriyah-cover.jpg',
        coverWebpPath: '/media/publications/hiwariyah-shiriyah-cover.webp',
        coverWidth: 560,
        coverHeight: 420,
        isLandscapeCover: true,
        pdfPath: '/media/publications/hiwariyah-shiriyah.pdf',
        pdfSizeBytes: 503486,
        legacyPdfPath: '2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf',
        sortOrder: 5,
    );

    $inner->books = [$book];
    $inner->diwans = [$diwan];
    $inner->bySlug = $book;

    $inner->artworks = [
        new GalleryItemView('artwork-01', 'لوحة 1', '/media/artworks/artwork-01.png', '/media/artworks/artwork-01.webp', 1),
    ];

    $inner->aiPortraits = [
        new GalleryItemView('portrait-01', 'بورتريه 1', '/media/ai-portraits/portrait-01.png', '/media/ai-portraits/portrait-01.webp', 1),
    ];

    $inner->interviews = [
        new InterviewView(
            youtubeId: 'i3TO7dkGChQ',
            title: 'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)',
            description: 'الجزء الثاني من المقابلة',
            startSeconds: 45,
            sortOrder: 3,
        ),
    ];

    $inner->articles = [
        new ArticleSummaryView(
            slug: 'yahya-ahmed-al-shuaibi',
            title: 'الفقيد يحيى أحمد الشعيبي',
            excerpt: 'وُلد في قرية طبيع...',
            sortOrder: 1,
            publishedDate: '2025/02/13',
            url: '/articles/yahya-ahmed-al-shuaibi',
        ),
    ];

    $inner->articleBySlug = new ArticleView(
        slug: 'yahya-ahmed-al-shuaibi',
        title: 'الفقيد يحيى أحمد الشعيبي',
        bodyHtml: '<p>نص المقال</p>',
        excerpt: 'وُلد في قرية طبيع...',
        authorSignature: 'د.عبد الكريم الشويطر',
        publishedDate: '2025/02/13',
        sortOrder: 1,
    );

    $inner->writingsPages[1] = new WritingsPageView(
        items: [
            new WritingCardView(
                slug: 'dirasah-naqdiyah',
                title: 'دراسة نقدية',
                excerpt: 'مقتطف...',
                publishedDate: '2025/08/22',
                url: '/essays/dirasah-naqdiyah',
                kind: 'editorial_essay',
            ),
        ],
        page: 1,
        perPage: 12,
        total: 35,
        hasMore: true,
    );

    $inner->poetryLetters = [
        new PoetryLetterSummaryView(
            slug: 'alif',
            letterName: 'الألف',
            title: 'حرف الألف',
            sortOrder: 1,
            url: '/poems/alif',
        ),
    ];

    $inner->poetryLetterBySlug = new PoetryLetterView(
        slug: 'alif',
        letterName: 'الألف',
        title: 'حرف الألف',
        bodyHtml: '<pre class="poem-verse">أتاني أبيت اللعن ** ** وتلك التي</pre>',
        sortOrder: 1,
    );
    $inner->editorialEssays = [
        new EditorialEssaySummaryView(
            slug: 'taqdimat',
            title: 'تقديمات',
            excerpt: 'تقديم وقراءة نقدية لديواني هلال الغربة ورحيل في أبعاد الأبجدية.',
            contextualHub: EditorialEssayHub::Diwans,
            publishedDate: '2025/02/22',
            url: '/essays/taqdimat',
        ),
    ];

    $inner->essayBySlug = new EditorialEssayView(
        slug: 'taqdimat',
        title: 'تقديمات',
        bodyHtml: '<p>قراءة نقدية</p>',
        excerpt: 'تقديم وقراءة نقدية لديواني هلال الغربة ورحيل في أبعاد الأبجدية.',
        contextualHub: EditorialEssayHub::Diwans,
        publishedDate: '2025/02/22',
    );

    $inner->homePage = new HomePageView(
        authorProfile: $inner->author,
        artworksCount: 77,
        writingsCount: 35,
        careerStats: [
            new CareerStatView('عاماً من الإبداع', 40, 'fas fa-pen-nib'),
            new CareerStatView('لوحة فنية', 77, 'fas fa-palette'),
        ],
        hubCards: [
            new HomeHubCardView(
                title: 'الأدب',
                description: 'تصفح المجموعات الشعرية والأعمال الأدبية.',
                url: '/literature',
                imageFallbackPath: '/media/publications/mahrajan-al-huruf-cover.png',
                imageWebpPath: '/media/publications/mahrajan-al-huruf-cover.webp',
                imageAlt: 'الأدب',
            ),
        ],
    );

    $inner->sitemapEntries = [
        new SitemapEntryView('/', null, 'weekly', '1.0'),
    ];

    $catalog->invalidate();

    expect($cache->get(CachedArchiveCatalog::VERSION_KEY))->toBe(2)
        ->and($catalog->authorProfile()?->fullName)->toBe('د. عبد الكريم الشويطر')
        ->and($catalog->authorProfile()?->fullName)->toBe('د. عبد الكريم الشويطر')
        ->and($inner->authorCalls)->toBe(2)
        ->and($catalog->privacyPolicy()?->title)->toBe('سياسة الخصوصية')
        ->and($catalog->privacyPolicy()?->title)->toBe('سياسة الخصوصية')
        ->and($inner->privacyCalls)->toBe(2)
        ->and($catalog->books())->toHaveCount(1)
        ->and($catalog->books())->toHaveCount(1)
        ->and($inner->booksCalls)->toBe(2)
        ->and($catalog->diwans())->toHaveCount(1)
        ->and($catalog->diwans()[0]->isLandscapeCover)->toBeTrue()
        ->and($catalog->diwans())->toHaveCount(1)
        ->and($inner->diwansCalls)->toBe(2)
        ->and($catalog->publicationBySlug('mahrajan-al-huruf')?->title)->toBe('مهرجان الحروف')
        ->and($catalog->publicationBySlug('mahrajan-al-huruf')?->title)->toBe('مهرجان الحروف')
        ->and($inner->publicationSlugCalls)->toBe(3)
        ->and($catalog->publicationBySlug('unknown-publication'))->toBeNull()
        ->and($catalog->publicationBySlug('unknown-publication'))->toBeNull()
        ->and($inner->publicationSlugCalls)->toBe(5)
        ->and($cache->has('archive.s1.v2.publications.slug.'.hash('sha256', 'unknown-publication')))->toBeFalse()
        ->and($catalog->artworks())->toHaveCount(1)
        ->and($catalog->artworks()[0]->slug)->toBe('artwork-01')
        ->and($inner->artworksCalls)->toBe(2)
        ->and($catalog->aiPortraits())->toHaveCount(1)
        ->and($catalog->aiPortraits()[0]->slug)->toBe('portrait-01')
        ->and($inner->aiPortraitsCalls)->toBe(2)
        ->and($catalog->interviews())->toHaveCount(1)
        ->and($catalog->interviews()[0]->youtubeId)->toBe('i3TO7dkGChQ')
        ->and($inner->interviewsCalls)->toBe(2)
        ->and($catalog->articles())->toHaveCount(1)
        ->and($catalog->articles()[0]->slug)->toBe('yahya-ahmed-al-shuaibi')
        ->and($catalog->articles())->toHaveCount(1)
        ->and($inner->articlesCalls)->toBe(2)
        ->and($catalog->articleBySlug('yahya-ahmed-al-shuaibi')?->title)->toBe('الفقيد يحيى أحمد الشعيبي')
        ->and($catalog->articleBySlug('yahya-ahmed-al-shuaibi')?->title)->toBe('الفقيد يحيى أحمد الشعيبي')
        ->and($inner->articleSlugCalls)->toBe(3)
        ->and($catalog->writingsPage(1)->total)->toBe(35)
        ->and($catalog->writingsPage(1)->items)->toHaveCount(1)
        ->and($inner->writingsPageCalls)->toBe(4)
        ->and($catalog->poetryLetters())->toHaveCount(1)
        ->and($catalog->poetryLetters()[0]->slug)->toBe('alif')
        ->and($catalog->poetryLetters()[0]->url)->toBe('/poems/alif')
        ->and($inner->poetryLettersCalls)->toBe(2)
        ->and($catalog->poetryLetterBySlug('alif')?->title)->toBe('حرف الألف')
        ->and($catalog->poetryLetterBySlug('alif')?->title)->toBe('حرف الألف')
        ->and($inner->poetryLetterSlugCalls)->toBe(3)
        ->and($catalog->poetryLetterBySlug('unknown-letter'))->toBeNull()
        ->and($catalog->poetryLetterBySlug('unknown-letter'))->toBeNull()
        ->and($inner->poetryLetterSlugCalls)->toBe(5)
        ->and($catalog->editorialEssays())->toHaveCount(1)
        ->and($catalog->editorialEssays()[0]->url)->toBe('/essays/taqdimat')
        ->and($catalog->editorialEssays())->toHaveCount(1)
        ->and($inner->editorialEssaysCalls)->toBe(2)
        ->and($catalog->editorialEssaysForHub(EditorialEssayHub::Diwans))->toHaveCount(1)
        ->and($catalog->editorialEssaysForHub(EditorialEssayHub::Diwans))->toHaveCount(1)
        ->and($inner->editorialEssaysForHubCalls)->toBe(2)
        ->and($catalog->editorialEssayBySlug('taqdimat')?->title)->toBe('تقديمات')
        ->and($catalog->editorialEssayBySlug('taqdimat')?->title)->toBe('تقديمات')
        ->and($inner->editorialEssaySlugCalls)->toBe(3)
        ->and($catalog->editorialEssayBySlug('unknown-essay'))->toBeNull()
        ->and($catalog->editorialEssayBySlug('unknown-essay'))->toBeNull()
        ->and($inner->editorialEssaySlugCalls)->toBe(5)
        ->and($cache->has('archive.s1.v2.editorial_essays.slug.'.hash('sha256', 'unknown-essay')))->toBeFalse()
        ->and($catalog->homePage()->artworksCount)->toBe(77)
        ->and($catalog->homePage()->writingsCount)->toBe(35)
        ->and($catalog->homePage()->hubCards)->toHaveCount(1)
        ->and($inner->homePageCalls)->toBe(2)
        ->and($catalog->sitemapEntries())->toHaveCount(1)
        ->and($catalog->sitemapEntries()[0]->path)->toBe('/')
        ->and($inner->sitemapEntriesCalls)->toBe(2);

    $inner->sitemapEntries = [
        new SitemapEntryView('/', null, 'weekly', '1.0'),
    ];

    $catalog->invalidate();
    expect($cache->get(CachedArchiveCatalog::VERSION_KEY))->toBe(3);
});

it('degrades gracefully to the underlying catalog when the cache store throws transiently', function (): void {
    $failingStore = new class extends ArrayStore
    {
        public function get($key): mixed
        {
            throw new RuntimeException('Cache database connection busy');
        }

        public function put($key, $value, $seconds): bool
        {
            throw new RuntimeException('Cache database connection busy');
        }
    };

    $inner = new class implements ArchiveCatalog
    {
        public function homePage(): HomePageView
        {
            return new HomePageView(null, 77, 35, [], []);
        }

        public function authorProfile(): ?AuthorProfileView
        {
            return null;
        }

        public function privacyPolicy(): ?PrivacyPolicyView
        {
            return null;
        }

        public function books(): array
        {
            return [];
        }

        public function diwans(): array
        {
            return [];
        }

        public function publicationBySlug(string $slug): ?PublicationView
        {
            return null;
        }

        public function artworks(): array
        {
            return [];
        }

        public function aiPortraits(): array
        {
            return [];
        }

        public function interviews(): array
        {
            return [];
        }

        public function articles(): array
        {
            return [];
        }

        public function articleBySlug(string $slug): ?ArticleView
        {
            return null;
        }

        public function writingsPage(int $page, int $perPage = 12): WritingsPageView
        {
            return new WritingsPageView([], $page, $perPage, 0, false);
        }

        public function poetryLetters(): array
        {
            return [];
        }

        public function poetryLetterBySlug(string $slug): ?PoetryLetterView
        {
            return null;
        }

        public function editorialEssays(): array
        {
            return [];
        }

        public function editorialEssaysForHub(EditorialEssayHub $hub): array
        {
            return [];
        }

        public function editorialEssayBySlug(string $slug): ?EditorialEssayView
        {
            return null;
        }

        public function sitemapEntries(): array
        {
            return [];
        }
    };

    $catalog = new CachedArchiveCatalog($inner, new Repository($failingStore));

    expect($catalog->homePage()->artworksCount)->toBe(77)
        ->and($catalog->writingsPage(1)->page)->toBe(1)
        ->and($catalog->articleBySlug('missing'))->toBeNull();
});
