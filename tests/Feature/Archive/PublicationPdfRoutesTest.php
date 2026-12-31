<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/**
 * Known-good baseline metadata from legacy-characterization-baseline.json
 * (independent source of truth captured against the pre-migration raw-PHP site).
 *
 * @return list<array{slug: string, type: string, title: string, back_url: string, bytes: int, sha256: string}>
 */
function baselinePublications(): array
{
    return [
        [
            'slug' => 'mahrajan-al-huruf',
            'type' => 'book',
            'title' => 'مهرجان الحروف',
            'back_url' => '/books',
            'bytes' => 1762864,
            'sha256' => '29ddd5721e097779143f0edee58a46e285c37da8ec5eec533b7630dd94ca0574',
        ],
        [
            'slug' => 'shir-al-hallaj-wa-falsafatuhu',
            'type' => 'book',
            'title' => 'شعر الحلاج وفلسفته',
            'back_url' => '/books',
            'bytes' => 2929656,
            'sha256' => 'ea7617330c4dac7d8526920f8b610d45cd1140bbec5bf6107ea7434d9e0725a3',
        ],
        [
            'slug' => 'al-arad-wa-al-alamat-al-tibbiyah',
            'type' => 'book',
            'title' => 'الأعراض والعلامات الطبية - كتاب طبي',
            'back_url' => '/books',
            'bytes' => 3753402,
            'sha256' => '0fa36781343bae34e8bf9ffd26b1f74e4587cabe0128746e657976c61e8734b8',
        ],
        [
            'slug' => 'hilal-al-ghurbah',
            'type' => 'diwan',
            'title' => 'ديوان هلال الغربة',
            'back_url' => '/diwans',
            'bytes' => 2360579,
            'sha256' => '938d878f9bfc400025df15b5b124e86f89e08739ba37c8c6c0e9091229a7f49d',
        ],
        [
            'slug' => 'rahil-fi-abad-al-abjadiyah',
            'type' => 'diwan',
            'title' => 'ديوان رحيل في أبعاد الأبجدية',
            'back_url' => '/diwans',
            'bytes' => 1496109,
            'sha256' => '5ec8fe198cd7b5aa87a428d13331780ef53b7e9bf4458e73b5b422a6e452748d',
        ],
        [
            'slug' => 'dairat-al-milh',
            'type' => 'diwan',
            'title' => 'ديوان دائرة الملح',
            'back_url' => '/diwans',
            'bytes' => 1360538,
            'sha256' => 'b25ca897be98dd81f6f7cd25306cb2f4be99f50e2b2e598dffc043a3c1cecc10',
        ],
        [
            'slug' => 'atbaq-shiriyah',
            'type' => 'diwan',
            'title' => 'ديوان أطباق شعرية',
            'back_url' => '/diwans',
            'bytes' => 1765542,
            'sha256' => 'd58ad3acefb061875d50a2ddaa0c89e4db0bd62c8f1a907d110b8395dc13887f',
        ],
        [
            'slug' => 'hiwariyah-shiriyah',
            'type' => 'diwan',
            'title' => 'حوارية شعرية',
            'back_url' => '/diwans',
            'bytes' => 503486,
            'sha256' => 'fe01c2b608ae89bcf685fdb623d813d0e8c58941674049027dbe0967cae687f6',
        ],
    ];
}

it('renders the in-browser PDF reader for all 8 live Publications with type-derived back links and iframe sources', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    foreach (baselinePublications() as $item) {
        $slug = $item['slug'];
        $expectedPdfUrl = '/media/publications/'.$slug.'.pdf';
        $expectedDownloadUrl = '/publications/'.$slug.'/download';

        $response = $this->get('/publications/'.$slug.'/read');

        $response
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('<title>قراءة - '.$item['title'].'</title>', false)
            ->assertSee('<span class="toolbar-title">'.$item['title'].'</span>', false)
            ->assertSee('href="'.$item['back_url'].'" class="btn-toolbar-action"', false)
            ->assertSee('href="'.$expectedDownloadUrl.'" class="btn-toolbar-action"', false)
            ->assertSee('data-pdf-download data-download-title="'.$item['title'].'"', false)
            ->assertSee('data-pdf-url="'.$expectedPdfUrl.'"', false)
            ->assertSee('id="readerStage"', false)
            ->assertSee('id="readerMobileBar"', false)
            ->assertSee('<iframe src="'.$expectedPdfUrl.'" id="pdfFrame"', false)
            ->assertSee('href="'.$expectedDownloadUrl.'"', false)
            ->assertSee('href="'.$expectedPdfUrl.'"', false)
            ->assertSee('<link rel="canonical" href="http://localhost/publications/'.$slug.'/read">', false)
            ->assertDontSee('pdf-reader.php', false)
            ->assertDontSee('download.php', false)
            ->assertDontSee('?from=', false);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        expect($csp)
            ->toContain("frame-ancestors 'self'")
            ->toContain("frame-src 'self'")
            ->toContain("object-src 'self'");
    }
});

it('preserves mobile and desktop view modes and viewport meta on the publication reader page', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/publications/mahrajan-al-huruf/read?view=mobile')
        ->assertOk()
        ->assertSessionHas('view_mode', 'mobile')
        ->assertSee('<html lang="ar" dir="rtl" class="view-mobile">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/publications/mahrajan-al-huruf/read">', false);

    $this->get('/publications/hilal-al-ghurbah/read?view=desktop')
        ->assertOk()
        ->assertSessionHas('view_mode', 'desktop')
        ->assertSee('<html lang="ar" dir="rtl" class="view-desktop">', false)
        ->assertSee('<meta name="viewport" content="width=1140">', false)
        ->assertSee('<link rel="canonical" href="http://localhost/publications/hilal-al-ghurbah/read">', false);

    $this->get('/publications/hilal-al-ghurbah/read?view=natural')
        ->assertOk()
        ->assertSessionMissing('view_mode')
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false);
});

it('streams all 8 live Publication PDFs with RFC 5987 UTF-8 headers and exact baseline SHA-256 checksums', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    foreach (baselinePublications() as $item) {
        $slug = $item['slug'];
        $expectedDisposition = sprintf(
            'attachment; filename="%s.pdf"; filename*=UTF-8\'\'%s',
            $slug,
            rawurlencode($item['title'].'.pdf'),
        );

        $response = $this->get('/publications/'.$slug.'/download');

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Length', (string) $item['bytes'])
            ->assertHeader('Content-Disposition', $expectedDisposition)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        expect((string) $response->headers->get('Cache-Control'))
            ->toContain('no-cache');

        expect((string) $response->headers->get('Content-Security-Policy'))
            ->toContain("frame-ancestors 'self'");

        $bytes = $response->streamedContent();
        $diskPath = public_path('media/publications/'.$slug.'.pdf');

        expect(strlen($bytes))->toBe($item['bytes'])
            ->and(hash('sha256', $bytes))->toBe($item['sha256'])
            ->and(hash_file('sha256', $diskPath))->toBe($item['sha256']);
    }
});

it('returns 404 and never leaks files for unknown slugs, unlinked PDFs, and traversal attempts', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $unlinkedSentinel = '%PDF-1.4 UNLINKED-SECRET-SENTINEL-DO-NOT-SERVE';
    $unlinkedPath = public_path('media/publications/unlinked-test-artifact.pdf');
    file_put_contents($unlinkedPath, $unlinkedSentinel);

    try {
        $forbiddenSlugs = [
            'unknown-publication',
            'unlinked-test-artifact',
            'unlinked-test-artifact.pdf',
            'mahrajan-al-huruf.pdf',
            'Mahrajan-Al-Huruf',
            '../.env',
            '..%2Fdatabase.sqlite',
            '..%2F..%2F.env',
            '2025/02/file.pdf',
            'nested/slug',
        ];

        foreach ($forbiddenSlugs as $probe) {
            foreach (['read', 'download'] as $action) {
                $response = $this->get('/publications/'.$probe.'/'.$action);

                $response->assertNotFound();

                $body = (string) $response->getContent();
                expect($body)
                    ->not->toContain('APP_KEY=')
                    ->not->toContain('SQLite format 3')
                    ->not->toContain($unlinkedSentinel);
            }
        }
    } finally {
        if (is_file($unlinkedPath)) {
            unlink($unlinkedPath);
        }
    }
});

it('returns 404 on both read and download when a registered publication PDF is missing or escapes public/media/publications', function (): void {
    DB::table('archive_publications')->insert([
        [
            'slug' => 'missing-pdf-book',
            'type' => 'book',
            'title' => 'كتاب بملف مفقود',
            'cover_path' => '/media/publications/mahrajan-al-huruf-cover.png',
            'cover_webp_path' => '/media/publications/mahrajan-al-huruf-cover.webp',
            'cover_width' => 752,
            'cover_height' => 1080,
            'is_landscape_cover' => false,
            'pdf_path' => '/media/publications/does-not-exist-on-disk.pdf',
            'pdf_size_bytes' => 1234,
            'legacy_pdf_path' => null,
            'sort_order' => 98,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'slug' => 'escaping-pdf-book',
            'type' => 'book',
            'title' => 'كتاب يحاول الخروج من المجلد',
            'cover_path' => '/media/publications/mahrajan-al-huruf-cover.png',
            'cover_webp_path' => '/media/publications/mahrajan-al-huruf-cover.webp',
            'cover_width' => 752,
            'cover_height' => 1080,
            'is_landscape_cover' => false,
            'pdf_path' => '/media/publications/../../../.env',
            'pdf_size_bytes' => 1234,
            'legacy_pdf_path' => null,
            'sort_order' => 99,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'slug' => 'outside-directory-asset',
            'type' => 'diwan',
            'title' => 'ديوان خارج مجلد المنشورات',
            'cover_path' => '/media/publications/mahrajan-al-huruf-cover.png',
            'cover_webp_path' => '/media/publications/mahrajan-al-huruf-cover.webp',
            'cover_width' => 752,
            'cover_height' => 1080,
            'is_landscape_cover' => false,
            'pdf_path' => '/favicon.svg',
            'pdf_size_bytes' => 1234,
            'legacy_pdf_path' => null,
            'sort_order' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    foreach (['missing-pdf-book', 'escaping-pdf-book', 'outside-directory-asset'] as $slug) {
        foreach (['read', 'download'] as $action) {
            $response = $this->get('/publications/'.$slug.'/'.$action);

            $response->assertNotFound();
            expect((string) $response->getContent())
                ->not->toContain('APP_KEY=')
                ->not->toContain('<svg');
        }
    }
});
