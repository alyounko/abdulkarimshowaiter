<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Src\Archive\Application\ArchiveCatalog;

it('returns null from ArchiveCatalog before any content is synced', function (): void {
    $catalog = app(ArchiveCatalog::class);

    expect($catalog->authorProfile())->toBeNull()
        ->and($catalog->privacyPolicy())->toBeNull();
});

it('syncs Author Profile and Privacy Policy idempotently via archive:sync and bumps cache version', function (): void {
    $this->artisan('archive:sync')
        ->assertSuccessful();

    expect(DB::table('archive_author_profiles')->count())->toBe(1)
        ->and(DB::table('archive_privacy_policies')->count())->toBe(1);

    $versionAfterFirstSync = Cache::get('archive.cache_version');
    expect($versionAfterFirstSync)->toBeInt()->toBeGreaterThanOrEqual(2);

    $catalog = app(ArchiveCatalog::class);
    $profile = $catalog->authorProfile();
    $policy = $catalog->privacyPolicy();

    expect($profile)->not->toBeNull()
        ->and($profile->fullName)->toBe('د. عبد الكريم عبد الله الشويطر')
        ->and($profile->birthDate)->toBe('١٩٥٠/٧/٢٤')
        ->and($profile->socialStatus)->toBe('متزوج وأب لأربعة أبناء وثلاث بنات')
        ->and($profile->biographyParagraphs)->toHaveCount(4)
        ->and($profile->portraitFallbackPath)->toBe('/media/archive/author-portrait.png')
        ->and($profile->portraitWebpPath)->toBe('/media/archive/author-portrait.webp')
        ->and($profile->curatedQuotes)->toHaveCount(3)
        ->and($profile->careerStats)->toHaveCount(4);

    expect($policy)->not->toBeNull()
        ->and($policy->title)->toBe('سياسة الخصوصية')
        ->and($policy->subtitle)->toBe('نحن نحمي معلوماتك الشخصية')
        ->and($policy->bodyHtml)->not->toContain('<!-- wp:')
        ->and($policy->bodyHtml)->not->toContain('wp:block')
        ->and($policy->bodyHtml)->toContain('mohammednajibalkainae@gmail.com')
        ->and($policy->plainText)->toContain('نحن في موقع الدكتور والشاعر والأديب عبدالكريم الشويطر نلتزم بحماية خصوصيتك');

    // Run a second time and verify strict idempotency + monotonic cache version bump
    $this->artisan('archive:sync')
        ->assertSuccessful();

    expect(DB::table('archive_author_profiles')->count())->toBe(1)
        ->and(DB::table('archive_privacy_policies')->count())->toBe(1)
        ->and(Cache::get('archive.cache_version'))->toBe($versionAfterFirstSync + 1);
});

it('invalidates cached ArchiveCatalog reads when archive:sync updates content', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $catalog = app(ArchiveCatalog::class);
    // Warm the cache on both read paths
    expect($catalog->authorProfile()?->heroTitle)->toBe('نبذة عن الدكتور')
        ->and($catalog->privacyPolicy()?->subtitle)->toBe('نحن نحمي معلوماتك الشخصية');

    // Mutate the database directly behind the cache to verify reads are indeed cached
    DB::table('archive_author_profiles')->update(['hero_title' => 'تعديل غير مخبأ']);
    expect($catalog->authorProfile()?->heroTitle)->toBe('نبذة عن الدكتور');

    // Now sync a modified YAML fixture through archive:sync
    $tempDir = storage_path('framework/testing/archive-sync-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        $yaml = file_get_contents(base_path('content/profile.yaml'));
        expect($yaml)->toBeString();

        $updatedYaml = str_replace(
            ['نبذة عن الدكتور', 'نحن نحمي معلوماتك الشخصية'],
            ['سيرة الدكتور المحدّثة', 'حماية بياناتك أولويتنا'],
            (string) $yaml,
        );

        file_put_contents($tempDir.'/profile.yaml', $updatedYaml);

        $this->artisan('archive:sync', ['--path' => $tempDir])
            ->assertSuccessful();

        expect($catalog->authorProfile()?->heroTitle)->toBe('سيرة الدكتور المحدّثة')
            ->and($catalog->privacyPolicy()?->subtitle)->toBe('حماية بياناتك أولويتنا');
    } finally {
        File::deleteDirectory($tempDir);
    }
});

it('fails cleanly when the content source directory is missing without corrupting existing data', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->artisan('archive:sync', ['--path' => storage_path('framework/testing/does-not-exist')])
        ->assertFailed();

    expect(DB::table('archive_author_profiles')->count())->toBe(1)
        ->and(DB::table('archive_privacy_policies')->count())->toBe(1);
});
