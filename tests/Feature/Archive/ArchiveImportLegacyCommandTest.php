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

it('imports all legacy prose completely, cleans markup deterministically, and is idempotent on re-run', function (): void {
    $legacySource = 'c:/wamp64/www/abdulkarimshowaiter/database.sqlite';
    expect(is_file($legacySource))->toBeTrue('Expected legacy SQLite fixture at '.$legacySource);

    $tempRoot = storage_path('framework/testing/legacy-import-'.uniqid());
    $tempSqlite = $tempRoot.'/database.sqlite';
    $tempOutput = $tempRoot.'/content';
    File::ensureDirectoryExists($tempRoot);
    copy($legacySource, $tempSqlite);

    try {
        $this->artisan('archive:import-legacy', [
            '--source' => $tempSqlite,
            '--output' => $tempOutput,
        ])->assertSuccessful();

        // 1. Exact DB counts
        expect(DB::table('archive_articles')->count())->toBe(30)
            ->and(DB::table('archive_editorial_essays')->count())->toBe(5)
            ->and(DB::table('archive_poetry_letters')->count())->toBe(26)
            ->and(DB::table('archive_privacy_policies')->count())->toBe(1)
            ->and(DB::table('archive_author_profiles')->count())->toBe(1);

        // 2. Versioned content files created
        expect(glob($tempOutput.'/articles/*.html'))->toHaveCount(30)
            ->and(glob($tempOutput.'/essays/*.md'))->toHaveCount(5)
            ->and(glob($tempOutput.'/poems/*.html'))->toHaveCount(26)
            ->and(is_file($tempOutput.'/profile.yaml'))->toBeTrue();

        // 3. Canonical Article titles, 1..30 order, 24 before 25, articles16 in Articles (not Poetry Letters)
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

        // 4. All 5 Editorial Essays with canonical slugs, hubs, and legacy aliases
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
            ->and($essaysBySlug['nubdhah-an-al-fannan']->legacy_slugs)->toContain(
                '%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86',
                'بذة-عن-الفنان',
                'نبذة-عن-الفنان',
            )
            ->and($essaysBySlug['muqaddimat-al-mukhtarat']->contextual_hub)->toBe('poems')
            ->and($essaysBySlug['dirasah-naqdiyah']->contextual_hub)->toBe('literature')
            ->and($essaysBySlug['dirasah-naqdiyah']->legacy_slugs)->toContain(
                '%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9',
                'دراسة_نقدية',
                'دراسة-نقدية',
            );

        // 5. All 26 Poetry Letters in canonical Arabic alphabet order, excluding articles16
        $letters = PoetryLetterRecord::query()->orderBy('sort_order')->get();
        expect($letters->pluck('sort_order')->all())->toBe(range(1, 26))
            ->and($letters->pluck('letter_name')->all())->toBe([
                'الألف', 'الباء', 'التاء', 'الجيم', 'الحاء', 'الخاء',
                'الدال', 'الذال', 'الراء', 'الزاي', 'السين', 'الشين',
                'الصاد', 'الضاد', 'الطاء', 'الظاء', 'العين', 'الغين',
                'الفاء', 'القاف', 'الكاف', 'اللام', 'الميم', 'النون',
                'الهاء', 'الواو',
            ])
            ->and($letters->first()?->slug)->toBe('alif')
            ->and($letters->last()?->slug)->toBe('waw');

        $allLetterLegacySlugs = $letters->flatMap(static fn (PoetryLetterRecord $l): array => $l->legacy_slugs)->all();
        expect($allLetterLegacySlugs)
            ->not->toContain('articles16')
            ->toContain('poems9', 'poems9-2', 'poems10', 'poems10-2', 'poems13', 'poems13-2', 'poems18', 'poems18-2', 'poems20', 'poems20-2', 'poems25', 'poems25-2');

        // 6. Markup cleanliness, strong depth <= 1, zero forbidden URLs, non-empty normalized_search_text, 1487 poem verses
        $verseCount = 0;
        foreach ($articles as $article) {
            expect($article->body_html)
                ->not->toContain('wordpress.com')
                ->not->toContain('abdulkarymalshowaiter.com')
                ->not->toContain('<!-- wp:')
                ->not->toContain('style=')
                ->not->toContain('wp-block-');
            expect(legacyStrongDepth($article->body_html))->toBeLessThanOrEqual(1);
            expect($article->normalized_search_text)->not->toBeEmpty();
            expect($article->excerpt)->not->toBeEmpty();
        }

        foreach ($essaysBySlug as $essay) {
            expect($essay->body_html)
                ->not->toContain('wordpress.com')
                ->not->toContain('abdulkarymalshowaiter.com')
                ->not->toContain('<!-- wp:')
                ->not->toContain('style=')
                ->not->toContain('wp-block-');
            expect(legacyStrongDepth($essay->body_html))->toBeLessThanOrEqual(1);
            expect($essay->normalized_search_text)->not->toBeEmpty();
        }

        foreach ($letters as $letter) {
            expect($letter->body_html)
                ->not->toContain('wordpress.com')
                ->not->toContain('abdulkarymalshowaiter.com')
                ->not->toContain('<!-- wp:')
                ->not->toContain('style=')
                ->not->toContain('wp-block-');
            expect(legacyStrongDepth($letter->body_html))->toBeLessThanOrEqual(1);
            expect($letter->normalized_search_text)->not->toBeEmpty();
            $verseCount += substr_count($letter->body_html, '<pre class="poem-verse">');
        }

        expect($verseCount)->toBe(1487);

        // Verify Arabic normalization allows finding "إب" via normalized "اب"
        expect($articles[29]->normalized_search_text)->toContain('مدينه اب بين الماضي والحاضر');

        // 7. Second run is 100% idempotent
        $firstSnapshot = [
            'articles' => ArticleRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all(),
            'essays' => EditorialEssayRecord::query()->orderBy('slug')->pluck('body_html', 'slug')->all(),
            'letters' => PoetryLetterRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all(),
        ];
        $cacheVersionAfterFirst = Cache::get('archive.cache_version');

        $this->artisan('archive:import-legacy', [
            '--source' => $tempSqlite,
            '--output' => $tempOutput,
        ])->assertSuccessful();

        expect(DB::table('archive_articles')->count())->toBe(30)
            ->and(DB::table('archive_editorial_essays')->count())->toBe(5)
            ->and(DB::table('archive_poetry_letters')->count())->toBe(26)
            ->and(Cache::get('archive.cache_version'))->toBe($cacheVersionAfterFirst + 1)
            ->and(ArticleRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all())->toBe($firstSnapshot['articles'])
            ->and(EditorialEssayRecord::query()->orderBy('slug')->pluck('body_html', 'slug')->all())->toBe($firstSnapshot['essays'])
            ->and(PoetryLetterRecord::query()->orderBy('sort_order')->pluck('body_html', 'slug')->all())->toBe($firstSnapshot['letters']);

        // 8. Future hand-authored Markdown file syncs cleanly via archive:sync
        file_put_contents($tempOutput.'/articles/31-future-essay.md', <<<'MD'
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

        $this->artisan('archive:sync', ['--path' => $tempOutput])->assertSuccessful();

        $future = ArticleRecord::query()->where('slug', 'future-markdown-article')->first();
        expect($future)->not->toBeNull()
            ->and($future->body_html)->toContain('<strong>جديد</strong>')
            ->and($future->normalized_search_text)->toContain('محافظه اب');
    } finally {
        File::deleteDirectory($tempRoot);
    }
});
