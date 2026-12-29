<?php

declare(strict_types=1);

use Src\Archive\Application\LegacyRedirectResolver;
use Src\Archive\Application\Port\LegacyRedirectMapReader;
use Src\Archive\Application\Redirect\DefaultLegacyRedirectResolver;
use Src\Archive\Application\Redirect\LegacyRedirectMap;
use Src\Archive\Domain\Redirect\LegacySlugNormalizer;

function makeResolverWithSampleMap(): LegacyRedirectResolver
{
    $reader = new class implements LegacyRedirectMapReader
    {
        public function read(): LegacyRedirectMap
        {
            return LegacyRedirectMap::fromRaw(
                slugTargets: [
                    'articles1' => '/articles/yahya-ahmed-al-shuaibi',
                    'articles24-2' => '/articles/demagoguery',
                    'articles25-2' => '/articles/ibb-governorate-reserve',
                    'poems1' => '/poems/alif',
                    'poems9-2' => '/poems/ra',
                    'poems10-2' => '/poems/zay',
                    '%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa' => '/essays/taqdimat',
                    '%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86' => '/essays/nubdhah-an-al-fannan',
                    '%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9' => '/essays/dirasah-naqdiyah',
                ],
                publicationPdfSlugs: [
                    '2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf' => 'mahrajan-al-huruf',
                    '2025/02/d987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf' => 'hilal-al-ghurbah',
                ],
            );
        }
    };

    return new DefaultLegacyRedirectResolver($reader);
}

it('normalizes slugs with up to 2x rawurldecode, trimming, case folding, separator swaps, and -2 suffix stripping', function (): void {
    expect(LegacySlugNormalizer::normalize('  /Books/  '))->toBe('books')
        ->and(LegacySlugNormalizer::normalize('%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa'))->toBe('تقديمات')
        ->and(LegacySlugNormalizer::normalize('%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa'))->toBe('تقديمات')
        ->and(LegacySlugNormalizer::normalize('تقديمات'))->toBe('تقديمات')
        // Triple encoding stops at 2x decoding per ADR-0005
        ->and(LegacySlugNormalizer::normalize('%2525d8%2525aa%2525d9%252582'))->toBe('%d8%aa%d9%82');

    expect(LegacySlugNormalizer::candidates('دراسة_نقدية'))
        ->toContain('دراسة_نقدية')
        ->toContain('دراسة-نقدية');

    expect(LegacySlugNormalizer::candidates('دراسة-نقدية'))
        ->toContain('دراسة-نقدية')
        ->toContain('دراسة_نقدية');

    expect(LegacySlugNormalizer::candidates('POEMS9-2'))
        ->toContain('poems9-2')
        ->toContain('poems9');

    expect(LegacySlugNormalizer::candidates('articles24-2'))
        ->toContain('articles24-2')
        ->toContain('articles24');
});

it('rejects empty, traversal, NUL-byte, and multi-segment slugs in LegacySlugNormalizer', function (string $badInput): void {
    expect(LegacySlugNormalizer::candidates($badInput))->toBe([]);
})->with([
    'empty' => [''],
    'spaces only' => ['   '],
    'slashes only' => ['///'],
    'dot-dot traversal' => ['../database.sqlite'],
    'encoded traversal' => ['..%2Fdatabase.sqlite'],
    'double-encoded traversal' => ['..%252Fdatabase.sqlite'],
    'backslash traversal' => ['..\\database.sqlite'],
    'multi-segment path' => ['articles/yahya'],
    'nul byte' => ["books\0.php"],
]);

it('resolves all static legacy hubs and leaked attachment slugs', function (string $legacySlug, string $expected): void {
    $resolver = makeResolverWithSampleMap();

    expect($resolver->resolveSlug($legacySlug))->toBe($expected);
})->with([
    ['about', '/about'],
    ['literature-works', '/literature'],
    ['books', '/books'],
    ['Books', '/books'],
    ['/Books/', '/books'],
    ['dawawin', '/diwans'],
    ['articles', '/articles'],
    ['poems', '/poems'],
    ['art-works', '/artworks'],
    ['ai-portraits', '/ai-portraits'],
    ['interviews', '/interviews'],
    ['contact-us', '/contact'],
    ['privacy-policy', '/privacy'],
    ['artwork-76', '/artworks'],
    ['artwork-77', '/artworks'],
]);

it('resolves dynamic articles, poetry letters, and editorial essays across encodings, separators, -2 suffixes, and known typos', function (string $legacySlug, string $expected): void {
    $resolver = makeResolverWithSampleMap();

    expect($resolver->resolveSlug($legacySlug))->toBe($expected);
})->with([
    'article standard' => ['articles1', '/articles/yahya-ahmed-al-shuaibi'],
    'article -2 suffixed' => ['articles24-2', '/articles/demagoguery'],
    'article unsuffixed alias' => ['articles24', '/articles/demagoguery'],
    'article25 unsuffixed alias' => ['articles25', '/articles/ibb-governorate-reserve'],
    'poetry letter standard' => ['poems1', '/poems/alif'],
    'poetry letter -2 suffixed' => ['poems9-2', '/poems/ra'],
    'poetry letter unsuffixed alias' => ['poems9', '/poems/ra'],
    'poetry letter uppercase' => ['POEMS10', '/poems/zay'],
    'essay double-encoded' => ['%25d8%25aa%25d9%2582%25d8%25af%25d9%258a%25d9%2585%25d8%25a7%25d8%25aa', '/essays/taqdimat'],
    'essay single-encoded' => ['%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa', '/essays/taqdimat'],
    'essay raw UTF-8' => ['تقديمات', '/essays/taqdimat'],
    'essay typo slug double-encoded' => ['%25d8%25a8%25d8%25b0%25d8%25a9-%25d8%25b9%25d9%2586-%25d8%25a7%25d9%2584%25d9%2581%25d9%2586%25d8%25a7%25d9%2586', '/essays/nubdhah-an-al-fannan'],
    'essay typo slug raw UTF-8' => ['بذة-عن-الفنان', '/essays/nubdhah-an-al-fannan'],
    'essay corrected title raw UTF-8' => ['نبذة-عن-الفنان', '/essays/nubdhah-an-al-fannan'],
    'essay corrected title encoded' => ['%d9%86%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86', '/essays/nubdhah-an-al-fannan'],
    'essay underscore variant' => ['دراسة_نقدية', '/essays/dirasah-naqdiyah'],
    'essay hyphen variant' => ['دراسة-نقدية', '/essays/dirasah-naqdiyah'],
    'essay double-encoded underscore' => ['%25d8%25af%25d8%25b1%25d8%25a7%25d8%25b3%25d8%25a9_%25d9%2586%25d9%2582%25d8%25af%25d9%258a%25d8%25a9', '/essays/dirasah-naqdiyah'],
]);

it('preserves ?view= only when explicitly mobile, desktop, or natural', function (): void {
    $resolver = makeResolverWithSampleMap();

    expect($resolver->resolveSlug('books', 'mobile'))->toBe('/books?view=mobile')
        ->and($resolver->resolveSlug('books', 'desktop'))->toBe('/books?view=desktop')
        ->and($resolver->resolveSlug('books', 'natural'))->toBe('/books?view=natural')
        ->and($resolver->resolveSlug('books', null))->toBe('/books')
        ->and($resolver->resolveSlug('books', ''))->toBe('/books')
        ->and($resolver->resolveSlug('books', 'tablet'))->toBe('/books')
        ->and($resolver->resolveSlug('books', 'MOBILE'))->toBe('/books')
        ->and($resolver->resolveLegacyPath('/index.php', 'mobile'))->toBe('/?view=mobile')
        ->and($resolver->resolveLegacyPath('/index.php', 'invalid'))->toBe('/');
});

it('resolves legacy PDF reader and download paths and rejects traversal or unregistered files', function (): void {
    $resolver = makeResolverWithSampleMap();
    $bookPdf = '2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf';
    $encodedBookPdf = '2025%2F02%2Fd8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf';

    expect($resolver->resolvePdfReader($bookPdf))->toBe('/publications/mahrajan-al-huruf/read')
        ->and($resolver->resolvePdfReader($encodedBookPdf, 'desktop'))->toBe('/publications/mahrajan-al-huruf/read?view=desktop')
        ->and($resolver->resolvePdfReader('/'.$bookPdf, 'bogus'))->toBe('/publications/mahrajan-al-huruf/read')
        ->and($resolver->resolvePdfDownload($bookPdf))->toBe('/publications/mahrajan-al-huruf/download')
        ->and($resolver->resolvePdfDownload($encodedBookPdf))->toBe('/publications/mahrajan-al-huruf/download');

    foreach ([
        '',
        '../database.sqlite',
        '..%2Fdatabase.sqlite',
        '..%252Fdatabase.sqlite',
        '2025/02/../.env',
        '2025/02/nonexistent.pdf',
        '2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a91.pdf',
        'https://evil.example/file.pdf',
        "2025/02/file.pdf\0.png",
    ] as $badPdf) {
        expect($resolver->resolvePdfReader($badPdf))->toBeNull()
            ->and($resolver->resolvePdfDownload($badPdf))->toBeNull();
    }
});

it('resolves legacy paths including /index.php and bare slugs while returning null for unknown or nested paths', function (): void {
    $resolver = makeResolverWithSampleMap();

    expect($resolver->resolveLegacyPath('/index.php'))->toBe('/')
        ->and($resolver->resolveLegacyPath('/INDEX.PHP'))->toBe('/')
        ->and($resolver->resolveLegacyPath('/Books/'))->toBe('/books')
        ->and($resolver->resolveLegacyPath('/dawawin', 'mobile'))->toBe('/diwans?view=mobile')
        ->and($resolver->resolveLegacyPath('/poems9'))->toBe('/poems/ra')
        ->and($resolver->resolveLegacyPath('/articles24-2'))->toBe('/articles/demagoguery')
        ->and($resolver->resolveLegacyPath('/%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa'))->toBe('/essays/taqdimat')
        ->and($resolver->resolveLegacyPath('/بذة-عن-الفنان'))->toBe('/essays/nubdhah-an-al-fannan')
        ->and($resolver->resolveLegacyPath('/'))->toBeNull()
        ->and($resolver->resolveLegacyPath('/unknown-legacy-slug'))->toBeNull()
        ->and($resolver->resolveLegacyPath('/api/unknown'))->toBeNull()
        ->and($resolver->resolveLegacyPath('/articles/nonexistent'))->toBeNull()
        ->and($resolver->resolveLegacyPath('/../database.sqlite'))->toBeNull();
});
