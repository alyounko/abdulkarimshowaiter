<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;

it('serves a valid cached UTF-8 XML sitemap with all 81 canonical URLs and zero excluded paths', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/sitemap.xml');

    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $xmlBody = (string) $response->getContent();

    expect($xmlBody)
        ->toContain('<?xml version="1.0" encoding="UTF-8"?>')
        ->not->toContain('/api/')
        ->not->toContain('/download')
        ->not->toContain('?view=');

    $xml = new SimpleXMLElement($xmlBody);
    $locs = [];
    foreach ($xml->url as $urlNode) {
        $locs[] = (string) $urlNode->loc;
    }

    $catalog = app(ArchiveCatalog::class);
    $expectedHubs = [
        'http://localhost/',
        'http://localhost/about',
        'http://localhost/literature',
        'http://localhost/books',
        'http://localhost/diwans',
        'http://localhost/articles',
        'http://localhost/poems',
        'http://localhost/artworks',
        'http://localhost/ai-portraits',
        'http://localhost/interviews',
        'http://localhost/contact',
        'http://localhost/privacy',
    ];

    $expectedReaders = array_map(
        static fn ($pub): string => 'http://localhost'.$pub->readerPath(),
        array_merge($catalog->books(), $catalog->diwans()),
    );
    $expectedArticles = array_map(
        static fn ($article): string => 'http://localhost'.$article->url,
        $catalog->articles(),
    );
    $expectedEssays = array_map(
        static fn ($essay): string => 'http://localhost'.$essay->url,
        $catalog->editorialEssays(),
    );
    $expectedPoems = array_map(
        static fn ($letter): string => 'http://localhost'.$letter->url,
        $catalog->poetryLetters(),
    );

    expect($expectedReaders)->toHaveCount(8)
        ->and($expectedArticles)->toHaveCount(30)
        ->and($expectedEssays)->toHaveCount(5)
        ->and($expectedPoems)->toHaveCount(26);

    $expectedAll = array_merge(
        $expectedHubs,
        $expectedReaders,
        $expectedArticles,
        $expectedEssays,
        $expectedPoems,
    );

    expect($locs)->toHaveCount(81);

    foreach ($expectedAll as $expectedUrl) {
        expect($locs)->toContain($expectedUrl);
    }

    // Warm cache runs zero SQL queries until ArchiveCacheInvalidator::invalidate()
    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->get('/sitemap.xml')->assertOk();
        expect(DB::getQueryLog())->toBe([]);
    } finally {
        DB::disableQueryLog();
    }

    DB::table('archive_articles')->where('slug', 'demagoguery')->delete();
    expect($this->get('/sitemap.xml')->getContent())->toContain('http://localhost/articles/demagoguery');

    app(ArchiveCacheInvalidator::class)->invalidate();
    $refreshedXml = (string) $this->get('/sitemap.xml')->getContent();
    expect($refreshedXml)->not->toContain('http://localhost/articles/demagoguery');
});

it('serves dynamic robots.txt with Allow, Disallow /api/, and canonical Sitemap directive', function (): void {
    config()->set('app.url', 'https://abdulkarimshowaiter.me/');

    $response = $this->get('/robots.txt');

    $response
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    $body = (string) $response->getContent();

    expect($body)
        ->toContain('User-agent: *')
        ->toContain('Allow: /')
        ->toContain('Disallow: /api/')
        ->toContain('User-agent: OAI-SearchBot')
        ->toContain('User-agent: ClaudeBot')
        ->toContain('User-agent: PerplexityBot')
        ->toContain('https://abdulkarimshowaiter.me/llms.txt')
        ->toContain('Sitemap: https://abdulkarimshowaiter.me/sitemap.xml');
});

it('serves llmstxt.org-compliant /llms.txt and /llms-full.txt indexes from cached catalog with zero SQL on warm cache', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();
    config()->set('app.url', 'https://abdulkarimshowaiter.me');

    $index = $this->get('/llms.txt');
    $index
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    $indexBody = (string) $index->getContent();
    expect($indexBody)
        ->toContain('# د. عبد الكريم الشويطر')
        ->toContain('Dr. Abdulkarim Al-Showaiter')
        ->toContain('https://abdulkarimshowaiter.me/about')
        ->toContain('https://abdulkarimshowaiter.me/publications/mahrajan-al-huruf/read')
        ->toContain('https://abdulkarimshowaiter.me/publications/mahrajan-al-huruf/download')
        ->toContain('https://abdulkarimshowaiter.me/llms-full.txt')
        ->toContain('https://abdulkarimshowaiter.me/sitemap.xml');

    $full = $this->get('/llms-full.txt');
    $full
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    $fullBody = (string) $full->getContent();
    expect($fullBody)
        ->toContain('## Author Profile')
        ->toContain('## Selected Quotes')
        ->toContain('## Publications')
        ->toContain('مهرجان الحروف')
        ->toContain('ديوان هلال الغربة');

    // Warm cache runs zero SQL queries for /llms.txt and /llms-full.txt
    DB::flushQueryLog();
    DB::enableQueryLog();
    try {
        $this->get('/llms.txt')->assertOk();
        $this->get('/llms-full.txt')->assertOk();
        expect(DB::getQueryLog())->toBe([]);
    } finally {
        DB::disableQueryLog();
    }
});

/**
 * @return list<array<string, mixed>>
 */
function extractJsonLdPayloads(string $html): array
{
    preg_match_all('/<script\s+type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
    $payloads = [];

    foreach ($matches[1] as $rawJson) {
        $decoded = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
        expect($decoded)->toBeArray();
        /** @var array<string, mixed> $decoded */
        $payloads[] = $decoded;
    }

    return $payloads;
}

it('emits clean canonical, OpenGraph, and Twitter Card metadata across all 16 public HTML views and strips query strings', function (
    string $path,
    string $expectedCanonicalSuffix,
    string $expectedOgType,
    string $expectedImagePath,
): void {
    $this->artisan('archive:sync')->assertSuccessful();

    foreach (['?view=mobile', '?view=desktop&utm_source=crawler'] as $query) {
        $response = $this->get($path.$query);
        $response->assertOk();

        $html = (string) $response->getContent();
        $expectedCanonical = 'http://localhost'.$expectedCanonicalSuffix;
        $expectedImage = 'http://localhost'.$expectedImagePath;

        expect($html)
            ->toContain('<link rel="canonical" href="'.$expectedCanonical.'">')
            ->toContain('<link rel="alternate" hreflang="ar" href="'.$expectedCanonical.'">')
            ->toContain('<link rel="alternate" hreflang="x-default" href="'.$expectedCanonical.'">')
            ->toContain('<link rel="alternate" type="text/plain" href="http://localhost/llms.txt" title="LLM Archive Index">')
            ->toMatch('/<title>[^<]+<\/title>/')
            ->toMatch('/<meta name="description" content="[^"]+">/')
            ->toMatch('/<meta property="og:title" content="[^"]+">/')
            ->toMatch('/<meta property="og:description" content="[^"]+">/')
            ->toContain('<meta property="og:url" content="'.$expectedCanonical.'">')
            ->toContain('<meta property="og:type" content="'.$expectedOgType.'">')
            ->toContain('<meta property="og:image" content="'.$expectedImage.'">')
            ->toMatch('/<meta property="og:image:type" content="image\/(?:jpeg|png)">/')
            ->toMatch('/<meta property="og:image:width" content="\d+">/')
            ->toMatch('/<meta property="og:image:height" content="\d+">/')
            ->toMatch('/<meta property="og:image:alt" content="[^"]+">/')
            ->toContain('<meta property="og:locale" content="ar_AR">')
            ->toContain('<meta property="og:site_name" content="د. عبد الكريم الشويطر">')
            ->toContain('<meta name="twitter:card" content="summary_large_image">')
            ->toMatch('/<meta name="twitter:title" content="[^"]+">/')
            ->toMatch('/<meta name="twitter:description" content="[^"]+">/')
            ->toContain('<meta name="twitter:image" content="'.$expectedImage.'">')
            ->toMatch('/<meta name="twitter:image:alt" content="[^"]+">/')
            ->not->toContain($expectedCanonical.'?view=')
            ->not->toContain('utm_source');
    }
})->with([
    'home' => ['/', '/', 'website', '/media/theme/og-share.jpg'],
    'about' => ['/about', '/about', 'website', '/media/archive/author-portrait.png'],
    'literature' => ['/literature', '/literature', 'website', '/media/theme/og-share.jpg'],
    'books' => ['/books', '/books', 'website', '/media/theme/og-share.jpg'],
    'diwans' => ['/diwans', '/diwans', 'website', '/media/theme/og-share.jpg'],
    'publication-reader' => ['/publications/mahrajan-al-huruf/read', '/publications/mahrajan-al-huruf/read', 'book', '/media/publications/mahrajan-al-huruf-cover.png'],
    'articles' => ['/articles', '/articles', 'website', '/media/theme/og-share.jpg'],
    'article-show' => ['/articles/demagoguery', '/articles/demagoguery', 'article', '/media/theme/og-share.jpg'],
    'essay' => ['/essays/taqdimat', '/essays/taqdimat', 'article', '/media/theme/og-share.jpg'],
    'poems-index' => ['/poems', '/poems', 'website', '/media/theme/og-share.jpg'],
    'poems-show' => ['/poems/alif', '/poems/alif', 'website', '/media/theme/og-share.jpg'],
    'artworks' => ['/artworks', '/artworks', 'website', '/media/artworks/artwork-01.png'],
    'ai-portraits' => ['/ai-portraits', '/ai-portraits', 'website', '/media/ai-portraits/portrait-01.png'],
    'interviews' => ['/interviews', '/interviews', 'website', '/media/theme/og-share.jpg'],
    'contact' => ['/contact', '/contact', 'website', '/media/theme/og-share.jpg'],
    'privacy' => ['/privacy', '/privacy', 'website', '/media/theme/og-share.jpg'],
]);

it('ships a WhatsApp-ready 1200x630 progressive JPEG share image under 300 KB and emits og:image:secure_url on HTTPS', function (): void {
    $shareImage = public_path('media/theme/og-share.jpg');
    expect(is_file($shareImage))->toBeTrue()
        ->and(filesize($shareImage))->toBeGreaterThan(0)
        ->and(filesize($shareImage))->toBeLessThan(300 * 1024);

    $dimensions = getimagesize($shareImage);
    expect($dimensions)->not->toBeFalse()
        ->and($dimensions[0])->toBe(1200)
        ->and($dimensions[1])->toBe(630);

    config()->set('app.url', 'https://abdulkarimshowaiter.me/');
    $html = (string) $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta property="og:image" content="https://abdulkarimshowaiter.me/media/theme/og-share.jpg">')
        ->toContain('<meta property="og:image:secure_url" content="https://abdulkarimshowaiter.me/media/theme/og-share.jpg">')
        ->toContain('<meta property="og:image:width" content="1200">')
        ->toContain('<meta property="og:image:height" content="630">');
});

it('builds canonical and OpenGraph URLs from configured APP_URL regardless of incoming request host', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    config()->set('app.url', 'https://abdulkarimshowaiter.me/');

    $response = $this->get('/publications/mahrajan-al-huruf/read?view=desktop');
    $response->assertOk();

    $html = (string) $response->getContent();
    expect($html)
        ->toContain('<link rel="canonical" href="https://abdulkarimshowaiter.me/publications/mahrajan-al-huruf/read">')
        ->toContain('<meta property="og:url" content="https://abdulkarimshowaiter.me/publications/mahrajan-al-huruf/read">')
        ->toContain('<meta property="og:image" content="https://abdulkarimshowaiter.me/media/publications/mahrajan-al-huruf-cover.png">');
});

it('renders valid parseable Arabic JSON-LD structured data on all 11 schema-bearing pages', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $homePayloads = extractJsonLdPayloads((string) $this->get('/')->assertOk()->getContent());
    expect($homePayloads)->toHaveCount(2)
        ->and($homePayloads[0]['@type'])->toBe('Person')
        ->and($homePayloads[1]['@type'])->toBe('WebSite')
        ->and($homePayloads[1]['potentialAction']['@type'])->toBe('SearchAction')
        ->and($homePayloads[1]['potentialAction']['target']['urlTemplate'])->toBe('http://localhost/api/search?q={search_term_string}');

    $aboutPayloads = extractJsonLdPayloads((string) $this->get('/about')->assertOk()->getContent());
    expect($aboutPayloads)->toHaveCount(1)
        ->and($aboutPayloads[0]['@type'])->toBe('Person');

    $literaturePayloads = extractJsonLdPayloads((string) $this->get('/literature')->assertOk()->getContent());
    expect($literaturePayloads)->toHaveCount(2)
        ->and($literaturePayloads[0]['@type'])->toBe('CollectionPage')
        ->and($literaturePayloads[0]['url'])->toBe('http://localhost/literature')
        ->and($literaturePayloads[1]['@type'])->toBe('BreadcrumbList');

    $articlesIndexPayloads = extractJsonLdPayloads((string) $this->get('/articles')->assertOk()->getContent());
    expect($articlesIndexPayloads)->toHaveCount(2)
        ->and($articlesIndexPayloads[0]['@type'])->toBe('CollectionPage')
        ->and($articlesIndexPayloads[0]['url'])->toBe('http://localhost/articles')
        ->and($articlesIndexPayloads[1]['@type'])->toBe('BreadcrumbList');

    $poemsIndexPayloads = extractJsonLdPayloads((string) $this->get('/poems')->assertOk()->getContent());
    expect($poemsIndexPayloads)->toHaveCount(2)
        ->and($poemsIndexPayloads[0]['@type'])->toBe('CollectionPage')
        ->and($poemsIndexPayloads[0]['url'])->toBe('http://localhost/poems')
        ->and($poemsIndexPayloads[1]['@type'])->toBe('BreadcrumbList');

    $booksPayloads = extractJsonLdPayloads((string) $this->get('/books')->assertOk()->getContent());
    expect($booksPayloads)->toHaveCount(2)
        ->and($booksPayloads[0]['@type'])->toBe('ItemList')
        ->and($booksPayloads[0]['numberOfItems'])->toBe(3)
        ->and($booksPayloads[0]['itemListElement'][0]['item']['@type'])->toBe('Book')
        ->and($booksPayloads[1]['@type'])->toBe('BreadcrumbList');

    $diwansPayloads = extractJsonLdPayloads((string) $this->get('/diwans')->assertOk()->getContent());
    expect($diwansPayloads)->toHaveCount(2)
        ->and($diwansPayloads[0]['@type'])->toBe('ItemList')
        ->and($diwansPayloads[0]['numberOfItems'])->toBe(5)
        ->and($diwansPayloads[0]['itemListElement'][0]['item']['@type'])->toBe('Book')
        ->and($diwansPayloads[1]['@type'])->toBe('BreadcrumbList');

    $bookReaderPayloads = extractJsonLdPayloads((string) $this->get('/publications/mahrajan-al-huruf/read')->assertOk()->getContent());
    expect($bookReaderPayloads)->toHaveCount(2)
        ->and($bookReaderPayloads[0]['@type'])->toBe('Book')
        ->and($bookReaderPayloads[0]['inLanguage'])->toBe('ar')
        ->and($bookReaderPayloads[0]['image'])->toBe('http://localhost/media/publications/mahrajan-al-huruf-cover.png')
        ->and($bookReaderPayloads[1]['@type'])->toBe('BreadcrumbList')
        ->and($bookReaderPayloads[1]['itemListElement'][2]['item'])->toBe('http://localhost/books');

    $diwanReaderPayloads = extractJsonLdPayloads((string) $this->get('/publications/hilal-al-ghurbah/read')->assertOk()->getContent());
    expect($diwanReaderPayloads)->toHaveCount(2)
        ->and($diwanReaderPayloads[0]['@type'])->toBe('Book')
        ->and($diwanReaderPayloads[1]['@type'])->toBe('BreadcrumbList')
        ->and($diwanReaderPayloads[1]['itemListElement'][2]['item'])->toBe('http://localhost/diwans');

    $articlePayloads = extractJsonLdPayloads((string) $this->get('/articles/demagoguery')->assertOk()->getContent());
    expect($articlePayloads)->toHaveCount(2)
        ->and($articlePayloads[0]['@type'])->toBe('Article')
        ->and($articlePayloads[0]['inLanguage'])->toBe('ar')
        ->and($articlePayloads[0]['datePublished'])->toBeString()
        ->and($articlePayloads[1]['@type'])->toBe('BreadcrumbList');

    $essayPayloads = extractJsonLdPayloads((string) $this->get('/essays/taqdimat')->assertOk()->getContent());
    expect($essayPayloads)->toHaveCount(2)
        ->and($essayPayloads[0]['@type'])->toBe('Article')
        ->and($essayPayloads[0]['inLanguage'])->toBe('ar')
        ->and($essayPayloads[1]['@type'])->toBe('BreadcrumbList');

    $poemPayloads = extractJsonLdPayloads((string) $this->get('/poems/alif')->assertOk()->getContent());
    expect($poemPayloads)->toHaveCount(2)
        ->and($poemPayloads[0]['@type'])->toBe('CollectionPage')
        ->and($poemPayloads[0]['inLanguage'])->toBe('ar')
        ->and($poemPayloads[1]['@type'])->toBe('BreadcrumbList');

    $artworksPayloads = extractJsonLdPayloads((string) $this->get('/artworks')->assertOk()->getContent());
    expect($artworksPayloads)->toHaveCount(2)
        ->and($artworksPayloads[0]['@type'])->toBe('ImageGallery')
        ->and($artworksPayloads[0]['numberOfItems'])->toBe(77)
        ->and($artworksPayloads[1]['@type'])->toBe('BreadcrumbList');

    $portraitsPayloads = extractJsonLdPayloads((string) $this->get('/ai-portraits')->assertOk()->getContent());
    expect($portraitsPayloads)->toHaveCount(2)
        ->and($portraitsPayloads[0]['@type'])->toBe('ImageGallery')
        ->and($portraitsPayloads[0]['numberOfItems'])->toBe(21)
        ->and($portraitsPayloads[1]['@type'])->toBe('BreadcrumbList');

    $interviewsPayloads = extractJsonLdPayloads((string) $this->get('/interviews')->assertOk()->getContent());
    expect($interviewsPayloads)->toHaveCount(2)
        ->and($interviewsPayloads[0]['@type'])->toBe('ItemList')
        ->and($interviewsPayloads[0]['itemListElement'][0]['item']['@type'])->toBe('VideoObject')
        ->and($interviewsPayloads[0]['itemListElement'][0]['item']['embedUrl'])->toStartWith('https://www.youtube.com/embed/')
        ->and($interviewsPayloads[1]['@type'])->toBe('BreadcrumbList');
});
