<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Src\Archive\Application\ArchiveCatalog;

/**
 * Load the captured pre-migration characterization baseline JSON (independent source of truth).
 *
 * @return array{
 *     homepage: array{
 *         art_count_target: int,
 *         quote_carousel: array{quotes: list<string>}
 *     },
 *     pages: array{
 *         published_pages: list<array{slug: string, request_path: string, glossary_category: string}>
 *     },
 *     pdf_reader: array{
 *         live_publications: list<array{pdf_path: string, request_path: string, title: string}>
 *     },
 *     download: array{
 *         live_publications: list<array{
 *             kind: string,
 *             title: string,
 *             pdf_path: string,
 *             request_path: string,
 *             disk_bytes: int,
 *             disk_sha256: string
 *         }>
 *     },
 *     inventory_manifest: array{
 *         counts: array{
 *             books: int,
 *             diwans: int,
 *             articles: int,
 *             editorial_essays: int,
 *             poetry_letters: int,
 *             artworks: int,
 *             ai_portraits: int,
 *             interviews: int,
 *             author_profile: int,
 *             privacy_policy: int
 *         }
 *     }
 * }
 */
function loadFullParityBaseline(): array
{
    $baselinePath = base_path('tests/Fixtures/legacy-characterization-baseline.json');

    expect(is_file($baselinePath))
        ->toBeTrue('Expected legacy characterization baseline at '.$baselinePath);

    $raw = (string) file_get_contents($baselinePath);
    if (str_starts_with($raw, "\xFF\xFE")) {
        $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
    } elseif (str_starts_with($raw, "\xFE\xFF")) {
        $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
    } elseif (str_starts_with($raw, "\xEF\xBB\xBF")) {
        $raw = substr($raw, 3);
    }

    /** @var array{
     *     homepage: array{
     *         art_count_target: int,
     *         quote_carousel: array{quotes: list<string>}
     *     },
     *     pages: array{
     *         published_pages: list<array{slug: string, request_path: string, glossary_category: string}>
     *     },
     *     pdf_reader: array{
     *         live_publications: list<array{pdf_path: string, request_path: string, title: string}>
     *     },
     *     download: array{
     *         live_publications: list<array{
     *             kind: string,
     *             title: string,
     *             pdf_path: string,
     *             request_path: string,
     *             disk_bytes: int,
     *             disk_sha256: string
     *         }>
     *     },
     *     inventory_manifest: array{
     *         counts: array{
     *             books: int,
     *             diwans: int,
     *             articles: int,
     *             editorial_essays: int,
     *             poetry_letters: int,
     *             artworks: int,
     *             ai_portraits: int,
     *             interviews: int,
     *             author_profile: int,
     *             privacy_policy: int
     *         }
     *     }
     * } $decoded */
    $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

    return $decoded;
}

describe('Full Legacy Parity Verification against Characterization Baseline', function (): void {
    it('resolves all 72/72 legacy published pages via 301 redirects to live 200 canonical routes and preserves all 10 inventory counts', function (): void {
        $this->artisan('archive:sync')->assertSuccessful();

        $baseline = loadFullParityBaseline();
        $counts = $baseline['inventory_manifest']['counts'];

        $catalog = app(ArchiveCatalog::class);
        expect($catalog->books())->toHaveCount($counts['books'])
            ->and($catalog->diwans())->toHaveCount($counts['diwans'])
            ->and($catalog->articles())->toHaveCount($counts['articles'])
            ->and($catalog->editorialEssays())->toHaveCount($counts['editorial_essays'])
            ->and($catalog->poetryLetters())->toHaveCount($counts['poetry_letters'])
            ->and($catalog->artworks())->toHaveCount($counts['artworks'])
            ->and($catalog->aiPortraits())->toHaveCount($counts['ai_portraits'])
            ->and($catalog->interviews())->toHaveCount($counts['interviews'])
            ->and($catalog->authorProfile())->not->toBeNull()
            ->and($catalog->privacyPolicy())->not->toBeNull();

        $publishedPages = $baseline['pages']['published_pages'];
        expect($publishedPages)->toHaveCount(72);

        $resolvedTargets = [];
        foreach ($publishedPages as $page) {
            $redirect = $this->get($page['request_path']);
            $redirect->assertStatus(301);

            $location = (string) $redirect->headers->get('Location');
            $targetPath = (string) parse_url($location, PHP_URL_PATH);

            expect($targetPath)
                ->toMatch('/^\/[a-z0-9\-\/]*$/')
                ->not->toContain('page.php');

            $resolvedTargets[$targetPath] = true;
        }

        // Verify every distinct canonical destination resolves 200 OK
        foreach (array_keys($resolvedTargets) as $canonicalPath) {
            $this->get($canonicalPath)
                ->assertOk()
                ->assertDontSee('page.php?slug=', false);
        }
    });

    it('streams all 8/8 live Publication PDFs with exact byte lengths and SHA-256 checksums matching the baseline', function (): void {
        $this->artisan('archive:sync')->assertSuccessful();

        $baseline = loadFullParityBaseline();
        $readerItems = $baseline['pdf_reader']['live_publications'];
        $downloadItems = $baseline['download']['live_publications'];

        expect($readerItems)->toHaveCount(8)
            ->and($downloadItems)->toHaveCount(8);

        foreach ($readerItems as $readerItem) {
            $redirect = $this->get($readerItem['request_path']);
            $redirect->assertStatus(301);

            $readerLocation = (string) $redirect->headers->get('Location');
            expect((string) parse_url($readerLocation, PHP_URL_PATH))
                ->toMatch('/^\/publications\/[a-z0-9-]+\/read$/');

            $this->get($readerLocation)
                ->assertOk()
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        }

        foreach ($downloadItems as $downloadItem) {
            $redirect = $this->get($downloadItem['request_path']);
            $redirect->assertStatus(301);

            $downloadLocation = (string) $redirect->headers->get('Location');
            expect((string) parse_url($downloadLocation, PHP_URL_PATH))
                ->toMatch('/^\/publications\/[a-z0-9-]+\/download$/');

            $pdfResponse = $this->get($downloadLocation);
            $pdfResponse
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')
                ->assertHeader('Content-Length', (string) $downloadItem['disk_bytes']);

            $streamedBytes = $pdfResponse->streamedContent();
            expect(strlen($streamedBytes))->toBe($downloadItem['disk_bytes'])
                ->and(hash('sha256', $streamedBytes))->toBe($downloadItem['disk_sha256']);
        }
    });

    it('renders homepage live 77 artwork counter, 3 baseline quotes, 3 canonical hubs, and serves strictly 35 writings on /api/articles', function (): void {
        $this->artisan('archive:sync')->assertSuccessful();

        $baseline = loadFullParityBaseline();
        $expectedArtCount = $baseline['homepage']['art_count_target'];
        $expectedQuotes = $baseline['homepage']['quote_carousel']['quotes'];

        expect($expectedArtCount)->toBe(77)
            ->and($expectedQuotes)->toHaveCount(3);

        $home = $this->get('/');
        $home
            ->assertOk()
            ->assertSee('data-target="77"', false)
            ->assertSee('href="/literature"', false)
            ->assertSee('href="/artworks"', false)
            ->assertSee('href="/ai-portraits"', false);

        foreach ($expectedQuotes as $quote) {
            $home->assertSee($quote, false);
        }

        $page1 = $this->getJson('/api/articles?page=1')->assertOk();
        $page2 = $this->getJson('/api/articles?page=2')->assertOk();
        $page3 = $this->getJson('/api/articles?page=3')->assertOk();
        $page4 = $this->getJson('/api/articles?page=4')->assertOk();

        expect($page1->json('total'))->toBe(35)
            ->and($page1->json('items'))->toHaveCount(12)
            ->and($page2->json('items'))->toHaveCount(12)
            ->and($page3->json('items'))->toHaveCount(11)
            ->and($page4->json('items'))->toHaveCount(0);

        $allItems = array_merge(
            $page1->json('items'),
            $page2->json('items'),
            $page3->json('items'),
        );

        $articles = array_filter($allItems, static fn (array $item): bool => $item['kind'] === 'article');
        $essays = array_filter($allItems, static fn (array $item): bool => $item['kind'] === 'editorial_essay');

        expect($allItems)->toHaveCount(35)
            ->and($articles)->toHaveCount(30)
            ->and($essays)->toHaveCount(5);

        $poetrySlugs = DB::table('archive_poetry_letters')->pluck('slug')->all();
        $gallerySlugs = DB::table('archive_gallery_items')->pluck('slug')->all();
        $returnedSlugs = array_column($allItems, 'slug');

        expect(array_intersect($returnedSlugs, $poetrySlugs))->toBe([])
            ->and(array_intersect($returnedSlugs, $gallerySlugs))->toBe([]);
    });

    it('handles Arabic diacritics, hamza, and 2-letter إب on /api/search while leaking zero attachments on لوحة', function (): void {
        $this->artisan('archive:sync')->assertSuccessful();

        $ibbHits = $this->getJson('/api/search?q='.urlencode('إب'))->assertOk()->json();
        $hamzaLessHits = $this->getJson('/api/search?q='.urlencode('اب'))->assertOk()->json();
        $diacriticHits = $this->getJson('/api/search?q='.urlencode('الشِّعر'))->assertOk()->json();

        expect($ibbHits)->not->toBeEmpty()
            ->and(array_column($ibbHits, 'url'))->toContain('/articles/ibb-governorate-reserve')
            ->and(array_column($ibbHits, 'url'))->toContain('/articles/ibb-between-past-and-present')
            ->and(array_column($hamzaLessHits, 'url'))->toBe(array_column($ibbHits, 'url'))
            ->and($diacriticHits)->not->toBeEmpty()
            ->and(array_column($diacriticHits, 'url'))->toContain('/articles/lyricism-in-poetry');

        /** @var list<array{title: string, url: string, excerpt: string, kind: string}> $paintingHits */
        $paintingHits = $this->getJson('/api/search?q='.urlencode('لوحة'))->assertOk()->json();
        expect($paintingHits)->not->toBeEmpty();

        foreach ($paintingHits as $hit) {
            expect($hit['url'])->not->toContain('artwork-76')
                ->and($hit['url'])->not->toContain('artwork-77')
                ->and($hit['kind'])->not->toBe('artwork')
                ->and($hit['kind'])->not->toBe('ai_portrait');
        }
    });

    it('preserves mobile, desktop, and natural view modes while keeping canonical link free of ?view=', function (): void {
        $this->artisan('archive:sync')->assertSuccessful();

        $this->get('/books?view=mobile')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl" class="view-mobile">', false)
            ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/books">', false);

        $this->get('/books?view=desktop')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl" class="view-desktop">', false)
            ->assertSee('<meta name="viewport" content="width=1140">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/books">', false);

        $this->get('/books?view=natural')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false)
            ->assertSee('<link rel="canonical" href="http://localhost/books">', false);
    });

    it('persists Inquiries in the database (never .txt), traps honeypot spam, and rate-limits at 5 per 10 minutes', function (): void {
        Mail::fake();
        RateLimiter::clear('inquiries|198.51.100.77');
        RateLimiter::clear('inquiries|198.51.100.78');

        config([
            'inquiries.notify_email' => 'owner@example.com',
            'honeypot.enabled' => true,
            'honeypot.randomize_name_field_name' => false,
        ]);

        // Honeypot trap does not persist
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->post('/contact', [
                'name' => 'Bot',
                'email' => 'bot@spam.example',
                'message' => 'Spam payload',
                'my_name' => 'trapped-value',
                'valid_from' => encrypt(now()->subMinutes(5)->timestamp),
            ])
            ->assertOk();

        $this->assertDatabaseCount('inquiries', 0);

        // 5 valid submissions succeed and persist; 6th returns 429
        $validPayload = [
            'name' => 'قارئ كريم',
            'email' => 'reader@example.com',
            'message' => 'رسالة تحقق شاملة قبل الإطلاق.',
            'my_name' => '',
            'valid_from' => encrypt(now()->subMinutes(5)->timestamp),
        ];

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.78'])
                ->post('/contact', $validPayload)
                ->assertRedirect('/contact');
        }

        $this->assertDatabaseCount('inquiries', 5);
        expect(is_file(base_path('data/contact-messages.txt')))->toBeFalse();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.78'])
            ->post('/contact', $validPayload)
            ->assertStatus(429)
            ->assertSee('تم تجاوز الحد المسموح', false);
    });

    it('serves 81 valid reachable canonical URLs in /sitemap.xml, valid /robots.txt, zero broken internal links, and zero missing WebPs across public/media', function (): void {
        $this->artisan('archive:sync')->assertSuccessful();

        // Robots.txt parity
        $robots = $this->get('/robots.txt');
        $robots
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        expect((string) $robots->getContent())
            ->toContain('User-agent: *')
            ->toContain('Allow: /')
            ->toContain('Disallow: /api/')
            ->toContain('Sitemap: ');

        // Sitemap.xml: exact 81 canonical URLs, all reachable with HTTP 200
        $sitemapResponse = $this->get('/sitemap.xml');
        $sitemapResponse
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = new SimpleXMLElement((string) $sitemapResponse->getContent());
        $locs = [];
        foreach ($xml->url as $node) {
            $locs[] = (string) $node->loc;
        }

        expect($locs)->toHaveCount(81)
            ->and(array_unique($locs))->toHaveCount(81);

        $checkedInternalPaths = [];
        foreach ($locs as $loc) {
            $path = (string) parse_url($loc, PHP_URL_PATH);
            $normalizedPath = $path === '' ? '/' : $path;

            $pageResponse = $this->get($normalizedPath);
            $pageResponse->assertOk();
            $checkedInternalPaths[$normalizedPath] = true;

            // Collect internal <a href="/..."> links on hubs and verify zero broken links
            $html = (string) $pageResponse->getContent();
            preg_match_all('/href="(\/[^"#?]*)"/', $html, $matches);
            foreach (array_unique($matches[1]) as $hrefPath) {
                if (
                    str_starts_with($hrefPath, '/media/')
                    || str_starts_with($hrefPath, '/build/')
                    || in_array($hrefPath, [
                        '/favicon.ico',
                        '/favicon-48x48.png',
                        '/favicon-192x192.png',
                        '/favicon.svg',
                        '/apple-touch-icon.png',
                    ], true)
                ) {
                    expect(is_file(public_path(ltrim($hrefPath, '/'))))
                        ->toBeTrue("Broken static asset link {$hrefPath} referenced on {$normalizedPath}");

                    continue;
                }

                if (! isset($checkedInternalPaths[$hrefPath])) {
                    $this->get($hrefPath)->assertOk();
                    $checkedInternalPaths[$hrefPath] = true;
                }
            }
        }

        // Zero missing WebP pairs across all raster images (.png, .jpg, .jpeg) in public/media/
        $mediaRoot = public_path('media');
        expect(is_dir($mediaRoot))->toBeTrue();

        $rasterCount = 0;
        $missingWebps = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($mediaRoot, FilesystemIterator::SKIP_DOTS),
        );

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            if (! in_array($extension, ['png', 'jpg', 'jpeg'], true)) {
                continue;
            }

            $rasterCount++;
            $webpSibling = preg_replace('/\.(png|jpe?g)$/i', '.webp', $file->getPathname());
            if (! is_string($webpSibling) || ! is_file($webpSibling)) {
                $missingWebps[] = $file->getPathname();
            }
        }

        expect($rasterCount)->toBeGreaterThanOrEqual(114)
            ->and($missingWebps)->toBe([]);
    });

    it('provides the InfinityFree cutover and rollback runbook covering backup, phpMyAdmin sync, smoke checks, and rollback', function (): void {
        $runbookPath = base_path('docs/deployment/infinityfree-cutover-runbook.md');

        expect($runbookPath)->toBeFile();

        $contents = (string) file_get_contents($runbookPath);

        foreach ([
            'database.sqlite',
            'data/contact-messages.txt',
            '2025/',
            'AI-Refind Arts/',
            '.htaccess',
            'PHP 8.4',
            'MariaDB 10.6',
            'InnoDB',
            'open_basedir',
            'FileZilla',
            'ftpupload.net',
            'DB_CONNECTION=mariadb',
            'CACHE_STORE=database',
            'SESSION_DRIVER=cookie',
            'QUEUE_CONNECTION=sync',
            'MAIL_MAILER=smtp',
            'INQUIRY_NOTIFY_EMAIL',
            'composer deploy:verify',
            'deploy-infinityfree.yml',
            'archive:export-sql --mode=full',
            'archive:export-sql --mode=archive-only',
            'phpMyAdmin',
            'CHECK',
            'inquiries',
            '/.env',
            '/public/index.php',
            '/sitemap.xml',
            '/robots.txt',
            '301',
            'Rollback',
        ] as $requiredTerm) {
            expect($contents)->toContain($requiredTerm);
        }
    });
});
