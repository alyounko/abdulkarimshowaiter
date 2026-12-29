<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Domain\Publication\PublicationType;

it('returns empty or null results from ArchiveCatalog before any content is synced', function (): void {
    $catalog = app(ArchiveCatalog::class);

    expect($catalog->authorProfile())->toBeNull()
        ->and($catalog->privacyPolicy())->toBeNull()
        ->and($catalog->books())->toBe([])
        ->and($catalog->diwans())->toBe([])
        ->and($catalog->publicationBySlug('mahrajan-al-huruf'))->toBeNull();
});

it('syncs Author Profile, Privacy Policy, and 8 Publications idempotently via archive:sync and bumps cache version', function (): void {
    $this->artisan('archive:sync')
        ->assertSuccessful();

    expect(DB::table('archive_author_profiles')->count())->toBe(1)
        ->and(DB::table('archive_privacy_policies')->count())->toBe(1)
        ->and(DB::table('archive_publications')->count())->toBe(8);

    $versionAfterFirstSync = Cache::get('archive.cache_version');
    expect($versionAfterFirstSync)->toBeInt()->toBeGreaterThanOrEqual(2);

    $catalog = app(ArchiveCatalog::class);
    $profile = $catalog->authorProfile();
    $policy = $catalog->privacyPolicy();
    $books = $catalog->books();
    $diwans = $catalog->diwans();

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

    expect($books)->toHaveCount(3)
        ->and($books[0]->slug)->toBe('mahrajan-al-huruf')
        ->and($books[1]->slug)->toBe('shir-al-hallaj-wa-falsafatuhu')
        ->and($books[2]->slug)->toBe('al-arad-wa-al-alamat-al-tibbiyah')
        ->and($books[2]->title)->toBe('الأعراض والعلامات الطبية - كتاب طبي')
        ->and($books[0]->isLandscapeCover)->toBeFalse()
        ->and($books[1]->isLandscapeCover)->toBeFalse()
        ->and($books[2]->isLandscapeCover)->toBeFalse();

    expect($diwans)->toHaveCount(5)
        ->and($diwans[0]->slug)->toBe('hilal-al-ghurbah')
        ->and($diwans[1]->slug)->toBe('rahil-fi-abad-al-abjadiyah')
        ->and($diwans[2]->slug)->toBe('dairat-al-milh')
        ->and($diwans[3]->slug)->toBe('atbaq-shiriyah')
        ->and($diwans[4]->slug)->toBe('hiwariyah-shiriyah')
        ->and($diwans[0]->isLandscapeCover)->toBeFalse()
        ->and($diwans[1]->isLandscapeCover)->toBeFalse()
        ->and($diwans[2]->isLandscapeCover)->toBeFalse()
        ->and($diwans[3]->isLandscapeCover)->toBeFalse()
        ->and($diwans[4]->isLandscapeCover)->toBeTrue()
        ->and($diwans[4]->coverWidth)->toBe(560)
        ->and($diwans[4]->coverHeight)->toBe(420);

    $fifthDiwan = $catalog->publicationBySlug('hiwariyah-shiriyah');
    expect($fifthDiwan)->not->toBeNull()
        ->and($fifthDiwan->type)->toBe(PublicationType::Diwan)
        ->and($fifthDiwan->legacyPdfPath)->toBe('2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf')
        ->and($fifthDiwan->pdfSizeBytes)->toBe(503486);

    // Run a second time and verify strict idempotency + monotonic cache version bump
    $this->artisan('archive:sync')
        ->assertSuccessful();

    expect(DB::table('archive_author_profiles')->count())->toBe(1)
        ->and(DB::table('archive_privacy_policies')->count())->toBe(1)
        ->and(DB::table('archive_publications')->count())->toBe(8)
        ->and(Cache::get('archive.cache_version'))->toBe($versionAfterFirstSync + 1);
});

it('invalidates cached ArchiveCatalog reads when archive:sync updates profile or publication content', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $catalog = app(ArchiveCatalog::class);
    // Warm the cache on profile, policy, books, diwans, and publication slug paths
    expect($catalog->authorProfile()?->heroTitle)->toBe('نبذة عن الدكتور')
        ->and($catalog->privacyPolicy()?->subtitle)->toBe('نحن نحمي معلوماتك الشخصية')
        ->and($catalog->books()[0]->title)->toBe('مهرجان الحروف')
        ->and($catalog->publicationBySlug('mahrajan-al-huruf')?->title)->toBe('مهرجان الحروف');

    // Mutate the database directly behind the cache to verify reads are indeed cached
    DB::table('archive_author_profiles')->update(['hero_title' => 'تعديل غير مخبأ']);
    DB::table('archive_publications')->where('slug', 'mahrajan-al-huruf')->update(['title' => 'عنوان غير مخبأ']);
    expect($catalog->authorProfile()?->heroTitle)->toBe('نبذة عن الدكتور')
        ->and($catalog->books()[0]->title)->toBe('مهرجان الحروف')
        ->and($catalog->publicationBySlug('mahrajan-al-huruf')?->title)->toBe('مهرجان الحروف');

    // Now sync modified YAML fixtures through archive:sync
    $tempDir = storage_path('framework/testing/archive-sync-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        $profileYaml = file_get_contents(base_path('content/profile.yaml'));
        $publicationsYaml = file_get_contents(base_path('content/publications.yaml'));
        expect($profileYaml)->toBeString()
            ->and($publicationsYaml)->toBeString();

        $updatedProfileYaml = str_replace(
            ['نبذة عن الدكتور', 'نحن نحمي معلوماتك الشخصية'],
            ['سيرة الدكتور المحدّثة', 'حماية بياناتك أولويتنا'],
            (string) $profileYaml,
        );

        $updatedPublicationsYaml = str_replace(
            'مهرجان الحروف',
            'مهرجان الحروف - طبعة محدّثة',
            (string) $publicationsYaml,
        );

        file_put_contents($tempDir.'/profile.yaml', $updatedProfileYaml);
        file_put_contents($tempDir.'/publications.yaml', $updatedPublicationsYaml);

        $this->artisan('archive:sync', ['--path' => $tempDir])
            ->assertSuccessful();

        expect($catalog->authorProfile()?->heroTitle)->toBe('سيرة الدكتور المحدّثة')
            ->and($catalog->privacyPolicy()?->subtitle)->toBe('حماية بياناتك أولويتنا')
            ->and($catalog->books()[0]->title)->toBe('مهرجان الحروف - طبعة محدّثة')
            ->and($catalog->publicationBySlug('mahrajan-al-huruf')?->title)->toBe('مهرجان الحروف - طبعة محدّثة');
    } finally {
        File::deleteDirectory($tempDir);
    }
});

it('fails cleanly when the content source directory is missing or publications.yaml is malformed without corrupting existing data', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->artisan('archive:sync', ['--path' => storage_path('framework/testing/does-not-exist')])
        ->assertFailed();

    $tempDir = storage_path('framework/testing/archive-sync-bad-pub-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        copy(base_path('content/profile.yaml'), $tempDir.'/profile.yaml');
        file_put_contents($tempDir.'/publications.yaml', "publications:\n  - slug: 'INVALID SLUG'\n");

        $this->artisan('archive:sync', ['--path' => $tempDir])
            ->assertFailed();
    } finally {
        File::deleteDirectory($tempDir);
    }

    expect(DB::table('archive_author_profiles')->count())->toBe(1)
        ->and(DB::table('archive_privacy_policies')->count())->toBe(1)
        ->and(DB::table('archive_publications')->count())->toBe(8);
});

it('sanitizes unsafe HTML payloads in hand-authored Markdown and HTML prose during archive:sync', function (): void {
    $tempDir = storage_path('framework/testing/archive-sync-sanitize-'.uniqid());
    File::ensureDirectoryExists($tempDir.'/articles');

    try {
        copy(base_path('content/profile.yaml'), $tempDir.'/profile.yaml');
        file_put_contents($tempDir.'/articles/01-authored.md', <<<'MD'
---
slug: authored-security-check
title: 'مقال اختبار الأمان'
sort_order: 1
published_at: '2026-04-01 10:00:00'
legacy_slugs: []
---

نص مع <a href="javascript:alert(1)">نقر</a> و <img src="x" onerror="alert(1)"> و <iframe src="https://evil.example"></iframe> و [رابط موثوق](https://example.com).
MD);

        $this->artisan('archive:sync', ['--path' => $tempDir])->assertSuccessful();

        $stored = DB::table('archive_articles')->where('slug', 'authored-security-check')->first();
        expect($stored)->not->toBeNull()
            ->and((string) $stored->body_html)
            ->toContain('<a href="https://example.com">رابط موثوق</a>')
            ->not->toContain('javascript:')
            ->not->toContain('onerror=')
            ->not->toContain('<iframe');
    } finally {
        File::deleteDirectory($tempDir);
    }
});

it('rejects duplicate slugs in articles, essays, and poems directories without corrupting existing data', function (string $subDir, string $fileA, string $fileB, string $content): void {
    $this->artisan('archive:sync')->assertSuccessful();
    $initialArticles = DB::table('archive_articles')->count();
    $initialEssays = DB::table('archive_editorial_essays')->count();
    $initialPoems = DB::table('archive_poetry_letters')->count();

    $tempDir = storage_path('framework/testing/archive-sync-dup-'.uniqid());
    File::ensureDirectoryExists($tempDir.'/'.$subDir);

    try {
        copy(base_path('content/profile.yaml'), $tempDir.'/profile.yaml');
        file_put_contents($tempDir.'/'.$subDir.'/'.$fileA, $content);
        file_put_contents($tempDir.'/'.$subDir.'/'.$fileB, $content);

        $this->artisan('archive:sync', ['--path' => $tempDir])->assertFailed();
    } finally {
        File::deleteDirectory($tempDir);
    }

    expect(DB::table('archive_articles')->count())->toBe($initialArticles)
        ->and(DB::table('archive_editorial_essays')->count())->toBe($initialEssays)
        ->and(DB::table('archive_poetry_letters')->count())->toBe($initialPoems);
})->with([
    'duplicate article slug' => [
        'articles',
        '01-a.md',
        '02-b.md',
        "---\nslug: duplicate-slug\ntitle: 'مقال مكرر'\nsort_order: 1\n---\n\nفقرة أولى.\n",
    ],
    'duplicate essay slug' => [
        'essays',
        'a.md',
        'b.md',
        "---\nslug: duplicate-essay\ntitle: 'تقديم مكرر'\ncontextual_hub: diwans\n---\n\nفقرة أولى.\n",
    ],
    'duplicate poetry letter slug' => [
        'poems',
        '01-alif.html',
        '02-alif-copy.html',
        "---\nslug: alif\nletter_name: 'الألف'\ntitle: 'حرف الألف'\nsort_order: 1\n---\n<pre class=\"poem-verse\">بيت شعر ** بيت شعر</pre>\n",
    ],
]);
