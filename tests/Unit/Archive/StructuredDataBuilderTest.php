<?php

declare(strict_types=1);

use Src\Archive\Application\ArticleView;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\CareerStatView;
use Src\Archive\Application\EditorialEssayView;
use Src\Archive\Application\GalleryItemView;
use Src\Archive\Application\HomePageView;
use Src\Archive\Application\InterviewView;
use Src\Archive\Application\PoetryLetterView;
use Src\Archive\Application\PublicationView;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Publication\PublicationType;

it('builds Person and WebSite with SearchAction JSON-LD for the homepage and normalizes trailing base URL slashes', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me/');

    $profile = new AuthorProfileView(
        fullName: 'د. عبد الكريم الشويطر',
        heroTitle: 'نبذة عن الدكتور',
        heroSubtitle: 'طبيب وشاعر وكاتب وفنان تشكيلي يمني',
        birthDate: '١٩٥٠/٧/٢٤',
        socialStatus: 'متزوج',
        biographyParagraphs: ['سيرة'],
        portraitFallbackPath: '/media/archive/author-portrait.png',
        portraitWebpPath: '/media/archive/author-portrait.webp',
        portraitAlt: 'د. عبد الكريم الشويطر',
        curatedQuotes: [],
        careerStats: [new CareerStatView('لوحة فنية', 77, 'fas fa-palette')],
    );

    $home = new HomePageView(
        authorProfile: $profile,
        artworksCount: 77,
        writingsCount: 35,
        careerStats: $profile->careerStats,
        hubCards: [],
    );

    $schemas = $builder->homePage($home);

    expect($schemas)->toHaveCount(2)
        ->and($schemas[0]['@context'])->toBe('https://schema.org')
        ->and($schemas[0]['@type'])->toBe('Person')
        ->and($schemas[0]['@id'])->toBe('https://abdulkarimshowaiter.me/#author')
        ->and($schemas[0]['name'])->toBe('د. عبد الكريم الشويطر')
        ->and($schemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/about')
        ->and($schemas[0]['image'])->toBe('https://abdulkarimshowaiter.me/media/archive/author-portrait.png')
        ->and($schemas[1]['@context'])->toBe('https://schema.org')
        ->and($schemas[1]['@type'])->toBe('WebSite')
        ->and($schemas[1]['url'])->toBe('https://abdulkarimshowaiter.me/')
        ->and($schemas[1]['inLanguage'])->toBe('ar')
        ->and($schemas[1]['potentialAction']['@type'])->toBe('SearchAction')
        ->and($schemas[1]['potentialAction']['target']['urlTemplate'])->toBe('https://abdulkarimshowaiter.me/api/search?q={search_term_string}')
        ->and($schemas[1]['potentialAction']['query-input'])->toBe('required name=search_term_string');
});

it('builds Person JSON-LD for the Author Profile page', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

    $profile = new AuthorProfileView(
        fullName: 'د. عبد الكريم الشويطر',
        heroTitle: 'نبذة عن الدكتور',
        heroSubtitle: 'السيرة الذاتية والمسيرة الأدبية والطبية',
        birthDate: '١٩٥٠/٧/٢٤',
        socialStatus: 'متزوج',
        biographyParagraphs: ['سيرة'],
        portraitFallbackPath: '/media/archive/author-portrait.png',
        portraitWebpPath: '/media/archive/author-portrait.webp',
        portraitAlt: 'د. عبد الكريم الشويطر',
        curatedQuotes: [],
        careerStats: [],
    );

    $schemas = $builder->authorProfile($profile);

    expect($schemas)->toHaveCount(1)
        ->and($schemas[0]['@context'])->toBe('https://schema.org')
        ->and($schemas[0]['@type'])->toBe('Person')
        ->and($schemas[0]['name'])->toBe('د. عبد الكريم الشويطر')
        ->and($schemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/about')
        ->and($schemas[0]['image'])->toBe('https://abdulkarimshowaiter.me/media/archive/author-portrait.png')
        ->and($schemas[0]['description'])->toBe('السيرة الذاتية والمسيرة الأدبية والطبية');
});

it('builds Book ItemList and BreadcrumbList JSON-LD for Books and Diwans collections', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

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
        legacyPdfPath: null,
        sortOrder: 1,
    );

    $schemas = $builder->publicationCollection(PublicationType::Book, [$book]);

    expect($schemas)->toHaveCount(2)
        ->and($schemas[0]['@type'])->toBe('ItemList')
        ->and($schemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/books')
        ->and($schemas[0]['numberOfItems'])->toBe(1)
        ->and($schemas[0]['itemListElement'][0]['position'])->toBe(1)
        ->and($schemas[0]['itemListElement'][0]['item']['@type'])->toBe('Book')
        ->and($schemas[0]['itemListElement'][0]['item']['name'])->toBe('مهرجان الحروف')
        ->and($schemas[0]['itemListElement'][0]['item']['inLanguage'])->toBe('ar')
        ->and($schemas[0]['itemListElement'][0]['item']['image'])->toBe('https://abdulkarimshowaiter.me/media/publications/mahrajan-al-huruf-cover.png')
        ->and($schemas[0]['itemListElement'][0]['item']['url'])->toBe('https://abdulkarimshowaiter.me/publications/mahrajan-al-huruf/read')
        ->and($schemas[0]['itemListElement'][0]['item']['author']['@type'])->toBe('Person')
        ->and($schemas[1]['@type'])->toBe('BreadcrumbList')
        ->and($schemas[1]['itemListElement'])->toHaveCount(3);
});

it('builds Book and BreadcrumbList JSON-LD for Publication reader pages using Book vs Diwan hierarchy', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

    $diwan = new PublicationView(
        slug: 'hilal-al-ghurbah',
        type: PublicationType::Diwan,
        title: 'ديوان هلال الغربة',
        coverPath: '/media/publications/hilal-al-ghurbah-cover.png',
        coverWebpPath: '/media/publications/hilal-al-ghurbah-cover.webp',
        coverWidth: 700,
        coverHeight: 1000,
        isLandscapeCover: false,
        pdfPath: '/media/publications/hilal-al-ghurbah.pdf',
        pdfSizeBytes: 2360579,
        legacyPdfPath: null,
        sortOrder: 1,
    );

    $schemas = $builder->publicationReader($diwan);

    expect($schemas)->toHaveCount(2)
        ->and($schemas[0]['@type'])->toBe('Book')
        ->and($schemas[0]['name'])->toBe('ديوان هلال الغربة')
        ->and($schemas[0]['inLanguage'])->toBe('ar')
        ->and($schemas[0]['image'])->toBe('https://abdulkarimshowaiter.me/media/publications/hilal-al-ghurbah-cover.png')
        ->and($schemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/publications/hilal-al-ghurbah/read')
        ->and($schemas[0]['author']['name'])->toBe('د. عبد الكريم الشويطر')
        ->and($schemas[1]['@type'])->toBe('BreadcrumbList')
        ->and($schemas[1]['itemListElement'])->toHaveCount(4)
        ->and($schemas[1]['itemListElement'][2]['name'])->toBe('الدواوين')
        ->and($schemas[1]['itemListElement'][2]['item'])->toBe('https://abdulkarimshowaiter.me/diwans')
        ->and($schemas[1]['itemListElement'][3]['name'])->toBe('ديوان هلال الغربة');
});

it('builds Article with ISO-8601 datePublished and BreadcrumbList JSON-LD for Articles and Editorial Essays', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

    $article = new ArticleView(
        slug: 'demagoguery',
        title: 'الغوغائية',
        bodyHtml: '<p>نص المقال</p>',
        excerpt: 'مقتطف عن الغوغائية',
        authorSignature: 'د. عبد الكريم الشويطر',
        publishedDate: '2025/02/13',
        sortOrder: 12,
    );

    $articleSchemas = $builder->article($article);

    expect($articleSchemas)->toHaveCount(2)
        ->and($articleSchemas[0]['@type'])->toBe('Article')
        ->and($articleSchemas[0]['headline'])->toBe('الغوغائية')
        ->and($articleSchemas[0]['datePublished'])->toBe('2025-02-13')
        ->and($articleSchemas[0]['inLanguage'])->toBe('ar')
        ->and($articleSchemas[0]['author']['name'])->toBe('د. عبد الكريم الشويطر')
        ->and($articleSchemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/articles/demagoguery')
        ->and($articleSchemas[1]['@type'])->toBe('BreadcrumbList')
        ->and($articleSchemas[1]['itemListElement'])->toHaveCount(4);

    $undatedEssay = new EditorialEssayView(
        slug: 'taqdimat',
        title: 'تقديمات',
        bodyHtml: '<p>قراءة نقدية</p>',
        excerpt: 'تقديم وقراءة نقدية للدواوين.',
        contextualHub: EditorialEssayHub::Diwans,
        publishedDate: null,
    );

    $essaySchemas = $builder->editorialEssay($undatedEssay);

    expect($essaySchemas)->toHaveCount(2)
        ->and($essaySchemas[0]['@type'])->toBe('Article')
        ->and($essaySchemas[0]['headline'])->toBe('تقديمات')
        ->and($essaySchemas[0]['inLanguage'])->toBe('ar')
        ->and($essaySchemas[0])->not->toHaveKey('datePublished')
        ->and($essaySchemas[1]['@type'])->toBe('BreadcrumbList')
        ->and($essaySchemas[1]['itemListElement'][1]['name'])->toBe('الدواوين')
        ->and($essaySchemas[1]['itemListElement'][1]['item'])->toBe('https://abdulkarimshowaiter.me/diwans');
});

it('builds CollectionPage and BreadcrumbList JSON-LD for Literature, Articles, and Poetry Anthology hubs', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

    $literature = $builder->literatureHub();
    expect($literature)->toHaveCount(2)
        ->and($literature[0]['@type'])->toBe('CollectionPage')
        ->and($literature[0]['url'])->toBe('https://abdulkarimshowaiter.me/literature')
        ->and($literature[0]['inLanguage'])->toBe('ar')
        ->and($literature[1]['@type'])->toBe('BreadcrumbList')
        ->and($literature[1]['itemListElement'])->toHaveCount(2);

    $articles = $builder->articlesIndex();
    expect($articles)->toHaveCount(2)
        ->and($articles[0]['@type'])->toBe('CollectionPage')
        ->and($articles[0]['url'])->toBe('https://abdulkarimshowaiter.me/articles')
        ->and($articles[1]['@type'])->toBe('BreadcrumbList')
        ->and($articles[1]['itemListElement'])->toHaveCount(3);

    $poems = $builder->poetryAnthology();
    expect($poems)->toHaveCount(2)
        ->and($poems[0]['@type'])->toBe('CollectionPage')
        ->and($poems[0]['url'])->toBe('https://abdulkarimshowaiter.me/poems')
        ->and($poems[1]['@type'])->toBe('BreadcrumbList')
        ->and($poems[1]['itemListElement'])->toHaveCount(3);
});

it('builds CollectionPage and BreadcrumbList JSON-LD for Poetry Letters', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

    $letter = new PoetryLetterView(
        slug: 'alif',
        letterName: 'الألف',
        title: 'حرف الألف',
        bodyHtml: '<pre class="poem-verse">بيت شعر</pre>',
        sortOrder: 1,
    );

    $schemas = $builder->poetryLetter($letter);

    expect($schemas)->toHaveCount(2)
        ->and($schemas[0]['@type'])->toBe('CollectionPage')
        ->and($schemas[0]['name'])->toBe('حرف الألف')
        ->and($schemas[0]['inLanguage'])->toBe('ar')
        ->and($schemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/poems/alif')
        ->and($schemas[1]['@type'])->toBe('BreadcrumbList')
        ->and($schemas[1]['itemListElement'])->toHaveCount(4)
        ->and($schemas[1]['itemListElement'][2]['item'])->toBe('https://abdulkarimshowaiter.me/poems');
});

it('builds ImageGallery and BreadcrumbList JSON-LD for Artworks and AI Portraits galleries', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

    $items = [
        new GalleryItemView('artwork-01', 'لوحة 1', '/media/artworks/artwork-01.png', '/media/artworks/artwork-01.webp', 1),
        new GalleryItemView('artwork-75', 'لوحة 75', '/media/artworks/artwork-75.jpg', '/media/artworks/artwork-75.webp', 75),
    ];

    $schemas = $builder->imageGallery(
        name: 'الأعمال الفنية',
        description: 'معرض لوحات فنية تشكيلية',
        path: '/artworks',
        items: $items,
    );

    expect($schemas)->toHaveCount(2)
        ->and($schemas[0]['@type'])->toBe('ImageGallery')
        ->and($schemas[0]['name'])->toBe('الأعمال الفنية')
        ->and($schemas[0]['inLanguage'])->toBe('ar')
        ->and($schemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/artworks')
        ->and($schemas[0]['numberOfItems'])->toBe(2)
        ->and($schemas[0]['associatedMedia'][0]['@type'])->toBe('ImageObject')
        ->and($schemas[0]['associatedMedia'][0]['contentUrl'])->toBe('https://abdulkarimshowaiter.me/media/artworks/artwork-01.png')
        ->and($schemas[0]['associatedMedia'][1]['encodingFormat'])->toBe('image/jpeg')
        ->and($schemas[1]['@type'])->toBe('BreadcrumbList');
});

it('builds ItemList of VideoObject entries and BreadcrumbList JSON-LD for Interviews', function (): void {
    $builder = new StructuredDataBuilder('https://abdulkarimshowaiter.me');

    $interviews = [
        new InterviewView(
            youtubeId: 'i3TO7dkGChQ',
            title: 'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)',
            description: 'الجزء الثاني من المقابلة',
            startSeconds: 45,
            sortOrder: 1,
        ),
    ];

    $schemas = $builder->interviews($interviews);

    expect($schemas)->toHaveCount(2)
        ->and($schemas[0]['@type'])->toBe('ItemList')
        ->and($schemas[0]['url'])->toBe('https://abdulkarimshowaiter.me/interviews')
        ->and($schemas[0]['numberOfItems'])->toBe(1)
        ->and($schemas[0]['itemListElement'][0]['position'])->toBe(1)
        ->and($schemas[0]['itemListElement'][0]['item']['@type'])->toBe('VideoObject')
        ->and($schemas[0]['itemListElement'][0]['item']['name'])->toBe('مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)')
        ->and($schemas[0]['itemListElement'][0]['item']['description'])->toBe('الجزء الثاني من المقابلة')
        ->and($schemas[0]['itemListElement'][0]['item']['thumbnailUrl'])->toBe('https://img.youtube.com/vi/i3TO7dkGChQ/hqdefault.jpg')
        ->and($schemas[0]['itemListElement'][0]['item']['embedUrl'])->toBe('https://www.youtube.com/embed/i3TO7dkGChQ?autoplay=1&rel=0&start=45')
        ->and($schemas[0]['itemListElement'][0]['item']['url'])->toBe('https://www.youtube.com/watch?v=i3TO7dkGChQ&t=45s')
        ->and($schemas[1]['@type'])->toBe('BreadcrumbList');
});
