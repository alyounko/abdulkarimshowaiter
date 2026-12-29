<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

function poetryMaxStrongDepth(string $html): int
{
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="poetry-depth-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $root = $dom->getElementById('poetry-depth-root');
    if ($root === null) {
        return 0;
    }

    $walk = static function (DOMNode $node, int $depth) use (&$walk): int {
        $current = $node instanceof DOMElement && strtolower($node->tagName) === 'strong'
            ? $depth + 1
            : $depth;

        $max = $current;
        foreach ($node->childNodes as $child) {
            $max = max($max, $walk($child, $current));
        }

        return $max;
    };

    return $walk($root, 0);
}

/**
 * Canonical 26 Poetry Letters in strict Arabic alphabetical order (omitting nonexistent ث and ي).
 *
 * @return list<array{sort_order: int, slug: string, letter_name: string, title: string, legacy_slug: string}>
 */
function canonicalPoetryLetters(): array
{
    return [
        ['sort_order' => 1, 'slug' => 'alif', 'letter_name' => 'الألف', 'title' => 'حرف الألف', 'legacy_slug' => 'poems1'],
        ['sort_order' => 2, 'slug' => 'ba', 'letter_name' => 'الباء', 'title' => 'حرف الباء', 'legacy_slug' => 'poems2'],
        ['sort_order' => 3, 'slug' => 'ta', 'letter_name' => 'التاء', 'title' => 'حرف التاء', 'legacy_slug' => 'poems3'],
        ['sort_order' => 4, 'slug' => 'jim', 'letter_name' => 'الجيم', 'title' => 'حرف الجيم', 'legacy_slug' => 'poems4'],
        ['sort_order' => 5, 'slug' => 'ha', 'letter_name' => 'الحاء', 'title' => 'حرف الحاء', 'legacy_slug' => 'poems5'],
        ['sort_order' => 6, 'slug' => 'kha', 'letter_name' => 'الخاء', 'title' => 'حرف الخاء', 'legacy_slug' => 'poems6'],
        ['sort_order' => 7, 'slug' => 'dal', 'letter_name' => 'الدال', 'title' => 'حرف الدال', 'legacy_slug' => 'poems7'],
        ['sort_order' => 8, 'slug' => 'dhal', 'letter_name' => 'الذال', 'title' => 'حرف الذال', 'legacy_slug' => 'poems8'],
        ['sort_order' => 9, 'slug' => 'ra', 'letter_name' => 'الراء', 'title' => 'حرف الراء', 'legacy_slug' => 'poems9-2'],
        ['sort_order' => 10, 'slug' => 'zay', 'letter_name' => 'الزاي', 'title' => 'حرف الزاي', 'legacy_slug' => 'poems10-2'],
        ['sort_order' => 11, 'slug' => 'sin', 'letter_name' => 'السين', 'title' => 'حرف السين', 'legacy_slug' => 'poems11'],
        ['sort_order' => 12, 'slug' => 'shin', 'letter_name' => 'الشين', 'title' => 'حرف الشين', 'legacy_slug' => 'poems12'],
        ['sort_order' => 13, 'slug' => 'sad', 'letter_name' => 'الصاد', 'title' => 'حرف الصاد', 'legacy_slug' => 'poems13-2'],
        ['sort_order' => 14, 'slug' => 'dad', 'letter_name' => 'الضاد', 'title' => 'حرف الضاد', 'legacy_slug' => 'poems14'],
        ['sort_order' => 15, 'slug' => 'taa', 'letter_name' => 'الطاء', 'title' => 'حرف الطاء', 'legacy_slug' => 'poems15'],
        ['sort_order' => 16, 'slug' => 'zaa', 'letter_name' => 'الظاء', 'title' => 'حرف الظاء', 'legacy_slug' => 'poems16'],
        ['sort_order' => 17, 'slug' => 'ayn', 'letter_name' => 'العين', 'title' => 'حرف العين', 'legacy_slug' => 'poems17'],
        ['sort_order' => 18, 'slug' => 'ghayn', 'letter_name' => 'الغين', 'title' => 'حرف الغين', 'legacy_slug' => 'poems18-2'],
        ['sort_order' => 19, 'slug' => 'fa', 'letter_name' => 'الفاء', 'title' => 'حرف الفاء', 'legacy_slug' => 'poems19'],
        ['sort_order' => 20, 'slug' => 'qaf', 'letter_name' => 'القاف', 'title' => 'حرف القاف', 'legacy_slug' => 'poems20-2'],
        ['sort_order' => 21, 'slug' => 'kaf', 'letter_name' => 'الكاف', 'title' => 'حرف الكاف', 'legacy_slug' => 'poems21'],
        ['sort_order' => 22, 'slug' => 'lam', 'letter_name' => 'اللام', 'title' => 'حرف اللام', 'legacy_slug' => 'poems22'],
        ['sort_order' => 23, 'slug' => 'mim', 'letter_name' => 'الميم', 'title' => 'حرف الميم', 'legacy_slug' => 'poems23'],
        ['sort_order' => 24, 'slug' => 'nun', 'letter_name' => 'النون', 'title' => 'حرف النون', 'legacy_slug' => 'poems24'],
        ['sort_order' => 25, 'slug' => 'haa', 'letter_name' => 'الهاء', 'title' => 'حرف الهاء', 'legacy_slug' => 'poems25-2'],
        ['sort_order' => 26, 'slug' => 'waw', 'letter_name' => 'الواو', 'title' => 'حرف الواو', 'legacy_slug' => 'poems26'],
    ];
}

it('renders the Poetry Anthology hub at /poems with strictly 26 real Poetry Letters in canonical Arabic alphabetical order', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/poems');

    $response
        ->assertOk()
        ->assertSee('class="poems-hero', false)
        ->assertSee('class="poems-hub-wrapper"', false)
        ->assertSee('<h1 class="poems-main-title brand-font display-4">مختارات من الشعر العربي</h1>', false)
        ->assertSee('مختارات من الشعر العربي كما انتقاها د. عبد الكريم الشويطر', false)
        ->assertSee('<link rel="canonical" href="http://localhost/poems">', false)
        ->assertSee('class="contextual-essays"', false)
        ->assertSee('href="/essays/muqaddimat-al-mukhtarat"', false)
        ->assertSee('مقدمة المختارات', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('articles16', false)
        ->assertDontSee('الحرف الجديد', false)
        ->assertDontSee('الجديد', false)
        ->assertDontSee('الثاء', false)
        ->assertDontSee('الياء', false)
        ->assertDontSee('page.php', false)
        ->assertDontSee('index.php', false);

    $html = (string) $response->getContent();

    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();

    $xpath = new DOMXPath($dom);
    $cards = $xpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " letter-card ")]');
    expect($cards)->not->toBeFalse()
        ->and($cards->length)->toBe(26);

    $expected = canonicalPoetryLetters();
    $renderedOrder = [];

    foreach ($cards as $index => $card) {
        assert($card instanceof DOMElement);
        $numberNode = $xpath->query('.//span[contains(@class, "letter-number")]', $card)->item(0);
        $nameNode = $xpath->query('.//span[contains(@class, "letter-name")]', $card)->item(0);

        $renderedOrder[] = [
            'number' => trim($numberNode?->textContent ?? ''),
            'name' => trim($nameNode?->textContent ?? ''),
            'href' => $card->getAttribute('href'),
        ];

        expect($card->getAttribute('href'))->toBe('/poems/'.$expected[$index]['slug'])
            ->and(trim($numberNode?->textContent ?? ''))->toBe((string) ($index + 1))
            ->and(trim($nameNode?->textContent ?? ''))->toBe($expected[$index]['letter_name']);
    }

    expect($renderedOrder)->toHaveCount(26)
        ->and($renderedOrder[0]['name'])->toBe('الألف')
        ->and($renderedOrder[25]['name'])->toBe('الواو');
});

it('excludes ?view= query parameter from canonical link on /poems and renders empty state before sync', function (): void {
    $this->get('/poems?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/poems">', false)
        ->assertSee('لا توجد مختارات شعرية متاحة حالياً', false)
        ->assertDontSee('class="contextual-essays"', false);
});

it('serves /poems from CachedArchiveCatalog without hitting the database until invalidated', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/poems')
        ->assertOk()
        ->assertSee('الألف', false);

    DB::table('archive_poetry_letters')
        ->where('slug', 'alif')
        ->update(['letter_name' => 'تعديل مباشر غير مخبأ']);

    $this->get('/poems')
        ->assertOk()
        ->assertSee('الألف', false)
        ->assertDontSee('تعديل مباشر غير مخبأ', false);
});

it('renders all 26 canonical /poems/{letter} pages with preserved poem-verse blocks, hemistich separators, zero nested strong bloat, and baseline parity', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $baselinePath = base_path('tests/Fixtures/legacy-characterization-baseline.json');
    expect(is_file($baselinePath))->toBeTrue('Expected legacy baseline fixture at '.$baselinePath);
    $baselineByLegacySlug = [];
    if (is_file($baselinePath)) {
        $rawBaseline = (string) file_get_contents($baselinePath);
        if (str_starts_with($rawBaseline, "\xFF\xFE")) {
            $rawBaseline = mb_convert_encoding(substr($rawBaseline, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($rawBaseline, "\xEF\xBB\xBF")) {
            $rawBaseline = substr($rawBaseline, 3);
        }
        /** @var array{pages?: array{published_pages?: list<array<string, mixed>>}} $baseline */
        $baseline = json_decode($rawBaseline, true);
        foreach ($baseline['pages']['published_pages'] ?? [] as $page) {
            if (($page['glossary_category'] ?? null) === 'poetry_letter' && is_string($page['slug'] ?? null)) {
                $baselineByLegacySlug[$page['slug']] = $page;
            }
        }
        expect($baselineByLegacySlug)->toHaveCount(26);
    }

    $totalVerseBlocks = 0;

    foreach (canonicalPoetryLetters() as $letter) {
        $url = '/poems/'.$letter['slug'];
        $response = $this->get($url);

        $response
            ->assertOk()
            ->assertSee('<h1 class="brand-font display-5 mb-2">'.$letter['title'].'</h1>', false)
            ->assertSee('<link rel="canonical" href="http://localhost'.$url.'">', false)
            ->assertSee('href="/poems"', false)
            ->assertSee('href="/"', false)
            ->assertSee('<pre class="poem-verse">', false)
            ->assertDontSee('<!-- wp:', false)
            ->assertDontSee('wp-block-verse', false)
            ->assertDontSee('page.php', false)
            ->assertDontSee('index.php', false);

        $html = (string) $response->getContent();

        $dom = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $contentBody = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " content-body ")]')->item(0);
        expect($contentBody)->toBeInstanceOf(DOMElement::class);

        $contentBodyHtml = '';
        if ($contentBody instanceof DOMElement) {
            foreach ($contentBody->childNodes as $child) {
                $serialized = $dom->saveHTML($child);
                if ($serialized !== false) {
                    $contentBodyHtml .= $serialized;
                }
            }
        }

        $verseNodes = $xpath->query('.//pre[contains(concat(" ", normalize-space(@class), " "), " poem-verse ")]', $contentBody);
        expect($verseNodes)->not->toBeFalse()
            ->and($verseNodes->length)->toBeGreaterThan(0);

        $totalVerseBlocks += $verseNodes->length;

        expect($contentBodyHtml)->toMatch('/\*\s*\*/')
            ->and(poetryMaxStrongDepth($contentBodyHtml))->toBeLessThanOrEqual(1);

        if (isset($baselineByLegacySlug[$letter['legacy_slug']])) {
            $normalizedBodyText = trim(preg_replace('/\s+/u', ' ', $contentBody->textContent) ?? '');
            $baselineBytes = (int) ($baselineByLegacySlug[$letter['legacy_slug']]['content_body_text_bytes'] ?? 0);
            expect(strlen($normalizedBodyText))->toBeGreaterThan((int) floor($baselineBytes * 0.85));
        }
    }

    expect($totalVerseBlocks)->toBe(1487);

    // Spot-check known-good verses from independent legacy source across early, short, and late letters
    $this->get('/poems/alif')
        ->assertOk()
        ->assertSee('أتاني أبيت اللعن أنك لُمتني ** ** وتلك التي أهتـــم منها وأنصبُ', false);

    $this->get('/poems/ta')
        ->assertOk()
        ->assertSee('أتوبُ إليكَ يا رحمنُ ممَّا ** جنيتُ وقد تكاثرتِ الذنوبُ', false);

    $this->get('/poems/waw')
        ->assertOk()
        ->assertSee('أستودع الله في بغداد لي قمراً * * بالكرخ من فلك الأزرار مطلعه', false);
});

it('returns 404 for unknown poetry letter slugs without polluting the catalog cache', function (string $unknownSlug): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $version = Cache::get('archive.cache_version', 1);
    $cacheKey = sprintf('archive.s1.v%d.poetry_letters.slug.%s', is_int($version) ? $version : 1, hash('sha256', $unknownSlug));

    $this->get('/poems/'.$unknownSlug)->assertNotFound();

    expect(Cache::has($cacheKey))->toBeFalse();
})->with([
    'nonexistent letter tha' => ['tha'],
    'nonexistent letter ya' => ['ya'],
    'legacy slug' => ['poems1'],
    'hijacked article slug' => ['articles16'],
    'arbitrary unknown' => ['unknown-poetry-letter'],
]);

it('excludes ?view= query parameter from canonical link on /poems/{letter} and caches valid letter reads', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/poems/alif?view=mobile')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/poems/alif">', false)
        ->assertSee('حرف الألف', false);

    // Mutate DB behind cache to confirm valid slug hits are cached
    DB::table('archive_poetry_letters')
        ->where('slug', 'alif')
        ->update(['title' => 'عنوان حرف غير مخبأ']);

    $this->get('/poems/alif')
        ->assertOk()
        ->assertSee('حرف الألف', false)
        ->assertDontSee('عنوان حرف غير مخبأ', false);
});
