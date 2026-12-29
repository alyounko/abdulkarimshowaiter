<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Src\Archive\Infrastructure\Persistence\Model\ArticleRecord;
use Src\Archive\Infrastructure\Persistence\Model\EditorialEssayRecord;
use Src\Archive\Infrastructure\Persistence\Model\PoetryLetterRecord;

function legacyStrongDepth(string $html): int
{
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="depth-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $root = $dom->getElementById('depth-root');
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
 * Builds a completely self-contained legacy WordPress SQLite database + uploads directory
 * inside a temporary test folder so CI runs 100% deterministically with zero external files.
 *
 * @return array{tempRoot: string, sqlitePath: string, mediaRoot: string, outputDir: string}
 */
function buildSelfContainedLegacyArchiveFixture(): array
{
    $tempRoot = storage_path('framework/testing/legacy-import-fixture-'.uniqid());
    $mediaDir = $tempRoot.DIRECTORY_SEPARATOR.'2025'.DIRECTORY_SEPARATOR.'02';
    $outputDir = $tempRoot.DIRECTORY_SEPARATOR.'content';
    File::ensureDirectoryExists($mediaDir);

    $curatedToLegacy = [
        'mahrajan-al-huruf.pdf' => 'd8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf',
        'mahrajan-al-huruf-cover.png' => '5-1.png',
        'shir-al-hallaj-wa-falsafatuhu.pdf' => 'd982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf',
        'shir-al-hallaj-wa-falsafatuhu-cover.png' => '1.png',
        'al-arad-wa-al-alamat-al-tibbiyah.pdf' => 'd8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf',
        'al-arad-wa-al-alamat-al-tibbiyah-cover.png' => 'untitled-design92.png',
        'hilal-al-ghurbah.pdf' => 'd987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf',
        'hilal-al-ghurbah-cover.png' => 'untitled-design91.png',
        'rahil-fi-abad-al-abjadiyah.pdf' => 'd8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf',
        'rahil-fi-abad-al-abjadiyah-cover.png' => '2-3.png',
        'dairat-al-milh.pdf' => 'd8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf',
        'dairat-al-milh-cover.png' => '4-1.png',
        'atbaq-shiriyah.pdf' => 'd8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf',
        'atbaq-shiriyah-cover.png' => '3-1.png',
        'hiwariyah-shiriyah.pdf' => 'd8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf',
        'hiwariyah-shiriyah-cover.jpg' => 'photo_2025-02-18_20-55-06.jpg',
    ];

    foreach ($curatedToLegacy as $curated => $legacy) {
        copy(public_path('media/publications/'.$curated), $mediaDir.DIRECTORY_SEPARATOR.$legacy);
    }

    $sqlitePath = $tempRoot.DIRECTORY_SEPARATOR.'database.sqlite';
    $pdo = new PDO('sqlite:'.$sqlitePath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE content (id INTEGER PRIMARY KEY AUTOINCREMENT, post_id INTEGER, title TEXT, slug TEXT, content TEXT, post_type TEXT, status TEXT, published_date TEXT)');

    $insert = $pdo->prepare('INSERT INTO content (post_id, title, slug, content, post_type, status, published_date) VALUES (?, ?, ?, ?, ?, ?, ?)');

    // Books hub (post_id=186) & Diwans hub (post_id=172)
    $booksHtml = <<<'HTML'
<!-- wp:columns -->
<div class="wp-block-columns">
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/5-1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading has-text-align-center is-service-name"><strong>مهرجان الحروف</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading has-text-align-center is-service-name">شعر الحلاج وفلسفته</h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d982d8b1d8a7d8a1d8a9-d8acd8afd98ad8afd8a9-d981d98a-d8b4d8b9d980d980d980d980d980d980d8b1-d8a7d984d8add980d980d980d980d980d984d8a7d8ac-d988d981d984d8b3d981d8aad987.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/untitled-design92.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading has-text-align-center is-service-name"> الأعراض والعلامات الطبية -  كتاب طبي </h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8a7d984d8a3d8b9d8b1d8a7d8b6-d988d8a7d984d8b9d984d8a7d985d8a7d8aa-.pdf">تنزيل</a></div>
  </div>
</div>
<!-- /wp:columns -->
HTML;

    $diwansHtml = <<<'HTML'
<!-- wp:columns -->
<div class="wp-block-columns">
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/untitled-design91.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان هلال الغربة</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d987d984d8a7d984-d8a7d984d8bad8b1d8a8d8a9.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/2-3.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان رحيل في أبعاد الأبجدية</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8b1d8add98ad984-d981d98a-d8a3d8a8d8b9d8a7d8af-d8a7d984d8a3d8a8d8acd8afd98ad8a9.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/4-1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان دائرة الملح</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8afd8a7d8a6d8b1d8a9-d8a7d984d985d984d8ad.pdf">تنزيل</a></div>
  </div>
</div>
<div class="wp-block-columns">
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/3-1.png?w=713" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>ديوان أطباق شعرية</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8a3d8b7d8a8d8a7d982-d8b4d8b9d8b1d98ad8a9.pdf">تنزيل</a></div>
  </div>
  <div class="wp-block-column">
    <figure class="wp-block-image"><img src="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/photo_2025-02-18_20-55-06.jpg?w=560" alt="" /></figure>
    <h3 class="wp-block-heading is-service-name"><strong>حوارية شعرية</strong></h3>
    <div class="wp-block-file"><a href="https://abdulkarimshowaiter.wordpress.com/wp-content/uploads/2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf">تنزيل</a></div>
  </div>
</div>
<!-- /wp:columns -->
HTML;

    $insert->execute([186, 'الكتب', 'books', $booksHtml, 'page', 'publish', '2025-02-10 10:00:00']);
    $insert->execute([172, 'الدواوين', 'dawawin', $diwansHtml, 'page', 'publish', '2025-02-10 10:00:00']);

    // 30 Articles + Articles Hub (post_id=468)
    $articleSpecs = [
        ['articles1', 'الفقيد يحيى أحمد الشعيبي'],
        ['articles2', 'الأستاذ محمد علي الربادي'],
        ['articles3', 'فترة المراهقة'],
        ['articles4', 'الفتنة'],
        ['articles5', 'المسميات'],
        ['articles6', 'الغنائية في الشعر'],
        ['articles7', 'عقدة الاختيار الخاطئ'],
        ['articles8', 'وجهة نظر في الحلول والاتحاد'],
        ['articles9', 'الأصول الوراثية'],
        ['articles10', 'حسن الخلق وحسن الخُلق'],
        ['articles11', 'أحداث غزة'],
        ['articles12', 'رأي في الصوفية والتصوف'],
        ['articles13', 'ثقافة الوصول'],
        ['articles14', 'الأنس ينفجر، والصمت يدمر'],
        ['articles15', 'الفيس بوك كما فهمته'],
        ['articles16', 'الحرف الجديد'],
        ['articles17', 'حرب شعواء على الجهاز التنفسي'],
        ['articles18', 'وجهة نظر- السلطة والمال'],
        ['articles19', 'الحماقة السياسية'],
        ['articles20', 'الأفكار الإلحادية'],
        ['articles21', 'الشعراء والمبدعين'],
        ['articles22', 'المنهج المعرفي للقرآن'],
        ['articles23', 'لماذا عاد العسكر'],
        ['articles24-2', 'الديماغوجية'],
        ['articles25-2', 'محمية محافظة إب'],
        ['articles26', 'الضمير'],
        ['articles27', 'محمد أحمد عبود باسلامة'],
        ['articles28', 'يحيى الشويطر في سطور'],
        ['articles29', 'استعمار المستقبل'],
        ['articles30', 'مدينة إب بين الماضي والحاضر'],
    ];

    $hubLinks = [];
    foreach ($articleSpecs as $index => [$legacySlug, $title]) {
        $hubLinks[] = sprintf(
            '<a href="page.php?slug=%s"><span class="article-card-title">%s</span></a>',
            $legacySlug,
            $title,
        );

        $deepStrong = str_repeat('<strong>', 6).'نص المقال '.$title.' عن إب الجميلة'.str_repeat('</strong>', 6);
        $rawHtml = '<!-- wp:buttons --><div class="wp-block-buttons"><a href="https://abdulkarimshowaiter.wordpress.com/articles">عودة</a></div><!-- /wp:buttons -->'
            .'<!-- wp:paragraph --><p style="text-align:right">'.$deepStrong.'</p><!-- /wp:paragraph -->'
            .'<p class="has-text-align-center"><strong>د. عبد الكريم الشويطر</strong></p>';

        $insert->execute([500 + $index, $title, $legacySlug, $rawHtml, 'page', 'publish', '2025-02-13 12:00:00']);
    }

    $insert->execute([468, 'المقالات', 'articles', '<div class="articles-grid">'.implode('', $hubLinks).'</div>', 'page', 'publish', '2025-02-13 10:00:00']);

    // 5 Editorial Essays
    $essaySpecs = [
        [1060, '%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa', 'تقديمات'],
        [1185, '%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9', 'مقدمة تعريفية'],
        [1194, '%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86', 'نبذة عن الفنان'],
        [1200, '%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa', 'مقدمة المختارات'],
        [1275, '%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9', 'دراسة نقدية'],
    ];

    foreach ($essaySpecs as [$postId, $legacySlug, $title]) {
        $rawHtml = '<!-- wp:paragraph --><p class="has-text-align-center"><strong>'.$title.'</strong></p><!-- /wp:paragraph -->'
            .'<p style="font-size:18px">قراءة نقدية وتمهيد أدبي حول '.$title.'.</p>';
        $insert->execute([$postId, $title, $legacySlug, $rawHtml, 'page', 'publish', '2025-03-17 09:00:00']);
    }

    // 26 Poetry Letters (including -2 WordPress duplication suffixes on 9, 10, 13, 18, 20, 25)
    $suffixedPoems = [9, 10, 13, 18, 20, 25];
    for ($i = 1; $i <= 26; $i++) {
        $legacySlug = in_array($i, $suffixedPoems, true) ? 'poems'.$i.'-2' : 'poems'.$i;
        $rawHtml = '<!-- wp:verse --><pre class="wp-block-verse has-text-align-center">الشطر الأول للقصيدة '.$i.' ** الشطر الثاني للقصيدة '.$i.'</pre><!-- /wp:verse -->';
        $insert->execute([700 + $i, 'حرف '.$i, $legacySlug, $rawHtml, 'page', 'publish', '2025-02-20 08:00:00']);
    }

    // Privacy Policy (post_id=195)
    $policyHtml = '<!-- wp:paragraph --><p class="has-text-align-center"><strong>مقدمة</strong></p><!-- /wp:paragraph -->'
        .'<p class="has-text-align-center">نحن في موقع الدكتور عبدالكريم الشويطر نلتزم بحماية خصوصيتك.</p>';
    $insert->execute([195, 'سياسة الخصوصية', 'privacy-policy', $policyHtml, 'page', 'publish', '2025-03-01 00:00:00']);

    return [
        'tempRoot' => $tempRoot,
        'sqlitePath' => $sqlitePath,
        'mediaRoot' => $tempRoot,
        'outputDir' => $outputDir,
    ];
}

it('imports all 10 legacy archive categories from a self-contained SQLite fixture, cleans markup deterministically, and is idempotent on re-run', function (): void {
    $fixture = buildSelfContainedLegacyArchiveFixture();

    try {
        $this->artisan('archive:import-legacy', [
            '--source' => $fixture['sqlitePath'],
            '--media-source' => $fixture['mediaRoot'],
            '--output' => $fixture['outputDir'],
        ])->assertSuccessful();

        // 1. Exact DB counts across ALL 10 content categories
        expect(DB::table('archive_author_profiles')->count())->toBe(1)
            ->and(DB::table('archive_privacy_policies')->count())->toBe(1)
            ->and(DB::table('archive_publications')->where('type', 'book')->count())->toBe(3)
            ->and(DB::table('archive_publications')->where('type', 'diwan')->count())->toBe(5)
            ->and(DB::table('archive_articles')->count())->toBe(30)
            ->and(DB::table('archive_editorial_essays')->count())->toBe(5)
            ->and(DB::table('archive_poetry_letters')->count())->toBe(26)
            ->and(DB::table('archive_gallery_items')->where('collection', 'artwork')->count())->toBe(77)
            ->and(DB::table('archive_gallery_items')->where('collection', 'ai_portrait')->count())->toBe(21)
            ->and(DB::table('archive_interviews')->count())->toBe(8);

        // 2. All versioned content files created in fresh output directory
        $out = $fixture['outputDir'];
        expect(is_file($out.'/profile.yaml'))->toBeTrue()
            ->and(is_file($out.'/publications.yaml'))->toBeTrue()
            ->and(is_file($out.'/artworks.yaml'))->toBeTrue()
            ->and(is_file($out.'/ai-portraits.yaml'))->toBeTrue()
            ->and(is_file($out.'/interviews.yaml'))->toBeTrue()
            ->and(glob($out.'/articles/*.html'))->toHaveCount(30)
            ->and(glob($out.'/essays/*.md'))->toHaveCount(5)
            ->and(glob($out.'/poems/*.html'))->toHaveCount(26);

        // 3. Canonical Article order, legacy aliases, and articles16 separation
        $articles = ArticleRecord::query()->orderBy('sort_order')->get();
        expect($articles->pluck('sort_order')->all())->toBe(range(1, 30))
            ->and($articles[0]->title)->toBe('الفقيد يحيى أحمد الشعيبي')
            ->and($articles[15]->title)->toBe('الحرف الجديد')
            ->and($articles[15]->legacy_slugs)->toContain('articles16')
            ->and($articles[23]->title)->toBe('الديماغوجية')
            ->and($articles[23]->legacy_slugs)->toContain('articles24-2', 'articles24')
            ->and($articles[24]->title)->toBe('محمية محافظة إب')
            ->and($articles[24]->legacy_slugs)->toContain('articles25-2', 'articles25')
            ->and($articles[29]->title)->toBe('مدينة إب بين الماضي والحاضر');

        // 4. All 5 Editorial Essays with canonical hubs & aliases
        $essaysBySlug = EditorialEssayRecord::query()->get()->keyBy('slug');
        expect($essaysBySlug->keys()->sort()->values()->all())->toBe([
            'dirasah-naqdiyah',
            'muqaddimah-tarifiyah',
            'muqaddimat-al-mukhtarat',
            'nubdhah-an-al-fannan',
            'taqdimat',
        ]);
        expect($essaysBySlug['taqdimat']->contextual_hub)->toBe('diwans')
            ->and($essaysBySlug['muqaddimah-tarifiyah']->contextual_hub)->toBe('artworks')
            ->and($essaysBySlug['nubdhah-an-al-fannan']->contextual_hub)->toBe('artworks')
            ->and($essaysBySlug['muqaddimat-al-mukhtarat']->contextual_hub)->toBe('poems')
            ->and($essaysBySlug['dirasah-naqdiyah']->contextual_hub)->toBe('literature');

        // 5. All 26 Poetry Letters in canonical Arabic alphabet order, excluding articles16
        $letters = PoetryLetterRecord::query()->orderBy('sort_order')->get();
        expect($letters->pluck('sort_order')->all())->toBe(range(1, 26))
            ->and($letters->first()?->slug)->toBe('alif')
            ->and($letters->last()?->slug)->toBe('waw');

        $allLetterLegacySlugs = $letters->flatMap(static fn (PoetryLetterRecord $l): array => $l->legacy_slugs)->all();
        expect($allLetterLegacySlugs)
            ->not->toContain('articles16')
            ->toContain('poems9', 'poems9-2', 'poems10', 'poems10-2', 'poems13', 'poems13-2', 'poems18', 'poems18-2', 'poems20', 'poems20-2', 'poems25', 'poems25-2');

        // 6. Markup cleanliness & strong depth <= 1
        foreach ($articles as $article) {
            expect($article->body_html)
                ->not->toContain('wordpress.com')
                ->not->toContain('<!-- wp:')
                ->not->toContain('style=')
                ->not->toContain('wp-block-');
            expect(legacyStrongDepth($article->body_html))->toBeLessThanOrEqual(1);
            expect($article->normalized_search_text)->not->toBeEmpty();
        }

        // 7. Second run is 100% idempotent
        $firstSnapshot = [
            'articles' => ArticleRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all(),
            'essays' => EditorialEssayRecord::query()->orderBy('slug')->pluck('body_html', 'slug')->all(),
            'letters' => PoetryLetterRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all(),
        ];
        $cacheVersionAfterFirst = Cache::get('archive.cache_version');

        $this->artisan('archive:import-legacy', [
            '--source' => $fixture['sqlitePath'],
            '--media-source' => $fixture['mediaRoot'],
            '--output' => $fixture['outputDir'],
        ])->assertSuccessful();

        expect(DB::table('archive_publications')->count())->toBe(8)
            ->and(DB::table('archive_articles')->count())->toBe(30)
            ->and(DB::table('archive_editorial_essays')->count())->toBe(5)
            ->and(DB::table('archive_poetry_letters')->count())->toBe(26)
            ->and(DB::table('archive_gallery_items')->count())->toBe(98)
            ->and(DB::table('archive_interviews')->count())->toBe(8)
            ->and(Cache::get('archive.cache_version'))->toBe($cacheVersionAfterFirst + 1)
            ->and(ArticleRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all())->toBe($firstSnapshot['articles'])
            ->and(EditorialEssayRecord::query()->orderBy('slug')->pluck('body_html', 'slug')->all())->toBe($firstSnapshot['essays'])
            ->and(PoetryLetterRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all())->toBe($firstSnapshot['letters']);

        // 8. Future hand-authored Markdown file syncs cleanly via archive:sync
        file_put_contents($out.'/articles/31-future-essay.md', <<<'MD'
---
slug: future-markdown-article
title: 'مقال مستقبلي بصيغة ماركداون'
sort_order: 31
published_at: '2026-02-01 12:00:00'
author_signature: 'د. عبد الكريم الشويطر'
legacy_slugs: []
---

هذا مقال **جديد** مكتوب مباشرة بـ Markdown في محافظة إبّ.
MD);

        $this->artisan('archive:sync', ['--path' => $out])->assertSuccessful();

        $future = ArticleRecord::query()->where('slug', 'future-markdown-article')->first();
        expect($future)->not->toBeNull()
            ->and($future->body_html)->toContain('<strong>جديد</strong>')
            ->and($future->normalized_search_text)->toContain('محافظه اب');
    } finally {
        File::deleteDirectory($fixture['tempRoot']);
    }
});

it('imports the real legacy database.sqlite when present locally with all 10 categories and exact 1487 poem verses', function (): void {
    $configured = getenv('LEGACY_SQLITE_PATH');
    $legacySource = is_string($configured) && trim($configured) !== ''
        ? $configured
        : 'c:/wamp64/www/abdulkarimshowaiter/database.sqlite';

    if (! is_file($legacySource)) {
        $this->markTestSkipped('External legacy database.sqlite is not present in this environment.');
    }

    $tempRoot = storage_path('framework/testing/real-legacy-import-'.uniqid());
    $tempSqlite = $tempRoot.'/database.sqlite';
    $tempOutput = $tempRoot.'/content';
    File::ensureDirectoryExists($tempRoot);
    copy($legacySource, $tempSqlite);

    try {
        $this->artisan('archive:import-legacy', [
            '--source' => $tempSqlite,
            '--output' => $tempOutput,
        ])->assertSuccessful();

        expect(DB::table('archive_author_profiles')->count())->toBe(1)
            ->and(DB::table('archive_privacy_policies')->count())->toBe(1)
            ->and(DB::table('archive_publications')->where('type', 'book')->count())->toBe(3)
            ->and(DB::table('archive_publications')->where('type', 'diwan')->count())->toBe(5)
            ->and(DB::table('archive_articles')->count())->toBe(30)
            ->and(DB::table('archive_editorial_essays')->count())->toBe(5)
            ->and(DB::table('archive_poetry_letters')->count())->toBe(26)
            ->and(DB::table('archive_gallery_items')->where('collection', 'artwork')->count())->toBe(77)
            ->and(DB::table('archive_gallery_items')->where('collection', 'ai_portrait')->count())->toBe(21)
            ->and(DB::table('archive_interviews')->count())->toBe(8);

        $letters = PoetryLetterRecord::query()->orderBy('sort_order')->get();
        $verseCount = 0;
        foreach ($letters as $letter) {
            expect(legacyStrongDepth($letter->body_html))->toBeLessThanOrEqual(1);
            $verseCount += substr_count($letter->body_html, '<pre class="poem-verse">');
        }

        expect($verseCount)->toBe(1487);

        $articles = ArticleRecord::query()->orderBy('sort_order')->get();
        expect($articles[29]->normalized_search_text)->toContain('مدينه اب بين الماضي والحاضر');
    } finally {
        File::deleteDirectory($tempRoot);
    }
});
