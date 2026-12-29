<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Infrastructure\Persistence\Model\ArticleRecord;
use Src\Archive\Infrastructure\Persistence\Model\EditorialEssayRecord;
use Src\Archive\Infrastructure\Persistence\Model\PoetryLetterRecord;

it('paginates /api/articles strictly across all 35 writings with zero Poetry Letters or AI Portraits leaked', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    // Confirm non-writing collections exist in DB so any leak would be caught
    expect(DB::table('archive_poetry_letters')->count())->toBe(26)
        ->and(DB::table('archive_gallery_items')->count())->toBeGreaterThan(0);

    $page1 = $this->getJson('/api/articles?page=1');
    $page1
        ->assertOk()
        ->assertJsonPath('page', 1)
        ->assertJsonPath('per_page', 12)
        ->assertJsonPath('total', 35)
        ->assertJsonPath('has_more', true)
        ->assertJsonCount(12, 'items');

    $cacheControl = (string) $page1->headers->get('Cache-Control');
    expect($cacheControl)->toContain('public')
        ->and($cacheControl)->toContain('max-age=300')
        ->and($cacheControl)->not->toContain('private')
        ->and($page1->headers->getCookies())->toBe([])
        ->and($page1->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    $page2 = $this->getJson('/api/articles?page=2');
    $page2
        ->assertOk()
        ->assertJsonPath('page', 2)
        ->assertJsonPath('per_page', 12)
        ->assertJsonPath('total', 35)
        ->assertJsonPath('has_more', true)
        ->assertJsonCount(12, 'items');

    $page3 = $this->getJson('/api/articles?page=3');
    $page3
        ->assertOk()
        ->assertJsonPath('page', 3)
        ->assertJsonPath('per_page', 12)
        ->assertJsonPath('total', 35)
        ->assertJsonPath('has_more', false)
        ->assertJsonCount(11, 'items');

    $page4 = $this->getJson('/api/articles?page=4');
    $page4
        ->assertOk()
        ->assertJsonPath('page', 4)
        ->assertJsonPath('per_page', 12)
        ->assertJsonPath('total', 35)
        ->assertJsonPath('has_more', false)
        ->assertJsonCount(0, 'items');

    $allItems = array_merge(
        $page1->json('items'),
        $page2->json('items'),
        $page3->json('items'),
    );

    expect($allItems)->toHaveCount(35);

    $articleSlugs = ArticleRecord::query()->pluck('slug')->all();
    $essaySlugs = EditorialEssayRecord::query()->pluck('slug')->all();
    $poetrySlugs = PoetryLetterRecord::query()->pluck('slug')->all();
    $gallerySlugs = DB::table('archive_gallery_items')->pluck('slug')->all();

    $returnedSlugs = array_column($allItems, 'slug');
    expect(array_unique($returnedSlugs))->toHaveCount(35);

    // Zero Poetry Letters, AI Portraits, Artworks, or hubs leaked
    expect(array_intersect($returnedSlugs, $poetrySlugs))->toBe([])
        ->and(array_intersect($returnedSlugs, $gallerySlugs))->toBe([])
        ->and(array_intersect($returnedSlugs, ['articles', 'about', 'contact-us', 'privacy-policy', 'literature-works', 'poems', 'art-works', 'interviews', 'books', 'dawawin', 'ai-portraits']))->toBe([]);

    // Exact 30 Articles + 5 Editorial Essays with canonical URLs and clean plain-text excerpts
    $articlesCount = 0;
    $essaysCount = 0;
    foreach ($allItems as $item) {
        expect($item)->toHaveKeys(['title', 'slug', 'url', 'excerpt', 'published_date', 'kind'])
            ->and($item['title'])->not->toBeEmpty()
            ->and($item['excerpt'])->not->toBeEmpty()
            ->and($item['excerpt'])->not->toContain('<p>')
            ->and($item['excerpt'])->not->toContain('<!--')
            ->and($item['published_date'])->toMatch('/^\d{4}\/\d{2}\/\d{2}$/');

        if ($item['kind'] === 'article') {
            $articlesCount++;
            expect($item['url'])->toBe('/articles/'.$item['slug'])
                ->and($articleSlugs)->toContain($item['slug']);
        } elseif ($item['kind'] === 'editorial_essay') {
            $essaysCount++;
            expect($item['url'])->toBe('/essays/'.$item['slug'])
                ->and($essaySlugs)->toContain($item['slug']);
        } else {
            $this->fail('Unexpected writing kind: '.(string) $item['kind']);
        }
    }

    expect($articlesCount)->toBe(30)
        ->and($essaysCount)->toBe(5);

    // Ordering check: newest published writing (dirasah-naqdiyah, 2025-08-22) is first
    expect($allItems[0]['slug'])->toBe('dirasah-naqdiyah')
        ->and($allItems[0]['kind'])->toBe('editorial_essay')
        ->and($allItems[0]['published_date'])->toBe('2025/08/22');
});

it('clamps invalid or negative page numbers and supports legacy ?page_num= on /api/articles', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $defaultPage = $this->getJson('/api/articles')->assertOk();
    $zeroPage = $this->getJson('/api/articles?page=0')->assertOk();
    $negativePage = $this->getJson('/api/articles?page=-7')->assertOk();
    $invalidPage = $this->getJson('/api/articles?page=not-a-number')->assertOk();

    expect($defaultPage->json('page'))->toBe(1)
        ->and($zeroPage->json('page'))->toBe(1)
        ->and($negativePage->json('page'))->toBe(1)
        ->and($invalidPage->json('page'))->toBe(1)
        ->and($zeroPage->json('items'))->toBe($defaultPage->json('items'));

    $page2ViaPage = $this->getJson('/api/articles?page=2')->assertOk();
    $page2ViaPageNum = $this->getJson('/api/articles?page_num=2')->assertOk();

    expect($page2ViaPageNum->json('page'))->toBe(2)
        ->and($page2ViaPageNum->json('items'))->toBe($page2ViaPage->json('items'));
});

it('serves backward-compatible flat JSON array on /api.php backed by the same clean 35-item catalog', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $canonicalPage1 = $this->getJson('/api/articles?page=1')->assertOk()->json('items');
    $legacyPage1 = $this->getJson('/api.php?page_num=1');

    $legacyPage1
        ->assertOk()
        ->assertJsonCount(12);

    $cacheControl = (string) $legacyPage1->headers->get('Cache-Control');
    expect($cacheControl)->toContain('public')
        ->and($cacheControl)->toContain('max-age=300');

    $legacyItems = $legacyPage1->json();
    expect($legacyItems)->toBeArray()
        ->and(array_is_list($legacyItems))->toBeTrue()
        ->and(array_column($legacyItems, 'slug'))->toBe(array_column($canonicalPage1, 'slug'));

    foreach ($legacyItems as $index => $item) {
        expect(array_keys($item))->toBe(['title', 'slug', 'url', 'excerpt', 'published_date'])
            ->and($item['title'])->toBe($canonicalPage1[$index]['title'])
            ->and($item['url'])->toBe($canonicalPage1[$index]['url'])
            ->and($item['excerpt'])->toBe($canonicalPage1[$index]['excerpt'])
            ->and($item['published_date'])->toBe($canonicalPage1[$index]['published_date']);
    }

    // Legacy page 3 has 11 items, page 4 is empty array, page 0 clamps to page 1
    $this->getJson('/api.php?page_num=3')->assertOk()->assertJsonCount(11);
    $this->getJson('/api.php?page_num=4')->assertOk()->assertExactJson([]);
    expect($this->getJson('/api.php?page_num=0')->assertOk()->json())->toBe($legacyItems);
});

it('serves /api/articles from CachedArchiveCatalog until invalidated', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $firstTitle = $this->getJson('/api/articles?page=1')->assertOk()->json('items.0.title');
    expect($firstTitle)->toBe('دراسة نقدية');

    DB::table('archive_editorial_essays')
        ->where('slug', 'dirasah-naqdiyah')
        ->update(['title' => 'دراسة نقدية معدّلة']);

    // Cached response still returns original title
    expect($this->getJson('/api/articles?page=1')->assertOk()->json('items.0.title'))
        ->toBe('دراسة نقدية');

    app(ArchiveCacheInvalidator::class)->invalidate();

    expect($this->getJson('/api/articles?page=1')->assertOk()->json('items.0.title'))
        ->toBe('دراسة نقدية معدّلة');
});
