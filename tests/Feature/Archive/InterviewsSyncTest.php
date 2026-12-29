<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Src\Archive\Application\ArchiveCatalog;

it('returns an empty list from ArchiveCatalog before interviews are synced', function (): void {
    $catalog = app(ArchiveCatalog::class);

    expect($catalog->interviews())->toBe([]);
});

it('syncs all 8 verified Interviews idempotently via archive:sync with corrected titles and start_seconds', function (): void {
    $this->artisan('archive:sync')
        ->assertSuccessful();

    expect(DB::table('archive_interviews')->count())->toBe(8);

    $catalog = app(ArchiveCatalog::class);
    $interviews = $catalog->interviews();

    expect($interviews)->toHaveCount(8);

    // Verify exact order, 11-char YouTube IDs, verified titles, and start_seconds
    $expected = [
        ['VchLP1GqaNY', 'لقاء مع قناة اليمن اليوم', null],
        ['IWlOCrm_pjY', 'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (1)', null],
        ['i3TO7dkGChQ', 'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)', 45],
        ['R4omI4bdb0U', 'مقابلة الأديب الطبيب الشاعر عبد الكريم الشويطر (3)', null],
        ['PwmfcpRjaa0', 'مقابلة عن الغبار للطبيب عبد الكريم الشويطر', null],
        ['BZu6RycJ9pU', 'مختارات من قصيدة إب الجميلة', null],
        ['jBCwrSBnacc', 'ألبوم مدينة.. اليمن-إب', null],
        ['vEgxSOI1qmI', 'مقتطفات من قصيدة إب الجميلة للشاعر الدكتور عبدالكريم الشويطر', null],
    ];

    foreach ($expected as $index => [$youtubeId, $title, $startSeconds]) {
        $interview = $interviews[$index];

        expect($interview->youtubeId)->toBe($youtubeId)
            ->and(strlen($interview->youtubeId))->toBe(11)
            ->and($interview->title)->toBe($title)
            ->and($interview->description)->not->toBeEmpty()
            ->and($interview->startSeconds)->toBe($startSeconds)
            ->and($interview->sortOrder)->toBe($index + 1);
    }

    // Video #3 propagates start_seconds=45 into embedUrl and watchUrl
    expect($interviews[2]->embedUrl())->toBe('https://www.youtube.com/embed/i3TO7dkGChQ?autoplay=1&rel=0&start=45')
        ->and($interviews[2]->watchUrl())->toBe('https://www.youtube.com/watch?v=i3TO7dkGChQ&t=45s');

    // Run a second time to verify strict idempotency
    $this->artisan('archive:sync')
        ->assertSuccessful();

    expect(DB::table('archive_interviews')->count())->toBe(8);
});

it('rejects malformed YouTube IDs such as trailing Arabic typo in interviews.yaml without corrupting existing rows', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $tempDir = storage_path('framework/testing/interviews-bad-id-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        File::copy(base_path('content/profile.yaml'), $tempDir.'/profile.yaml');
        file_put_contents($tempDir.'/interviews.yaml', <<<'YAML'
interviews:
  - youtube_id: 'R4omI4bdb0Uر'
    title: 'مقابلة الأديب الطبيب الشاعر عبد الكريم الشويطر (3)'
    description: 'الجزء الثالث من المقابلة'
YAML);

        $this->artisan('archive:sync', ['--path' => $tempDir])
            ->assertFailed();

        // Existing 8 valid rows remain intact
        expect(DB::table('archive_interviews')->count())->toBe(8);
    } finally {
        File::deleteDirectory($tempDir);
    }
});

it('rejects duplicate YouTube IDs in interviews.yaml without corrupting existing rows', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $tempDir = storage_path('framework/testing/interviews-dup-id-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        File::copy(base_path('content/profile.yaml'), $tempDir.'/profile.yaml');
        file_put_contents($tempDir.'/interviews.yaml', <<<'YAML'
interviews:
  - youtube_id: 'VchLP1GqaNY'
    title: 'لقاء أول'
    description: 'وصف أول'
  - youtube_id: 'VchLP1GqaNY'
    title: 'لقاء مكرر'
    description: 'وصف مكرر'
YAML);

        $this->artisan('archive:sync', ['--path' => $tempDir])
            ->assertFailed();

        expect(DB::table('archive_interviews')->count())->toBe(8);
    } finally {
        File::deleteDirectory($tempDir);
    }
});

it('invalidates cached interviews reads when archive:sync updates interviews.yaml', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $catalog = app(ArchiveCatalog::class);
    expect($catalog->interviews()[0]->title)->toBe('لقاء مع قناة اليمن اليوم');

    // Mutate DB behind cache to confirm cached read
    DB::table('archive_interviews')
        ->where('youtube_id', 'VchLP1GqaNY')
        ->update(['title' => 'عنوان غير مخبأ']);

    expect($catalog->interviews()[0]->title)->toBe('لقاء مع قناة اليمن اليوم');

    $tempDir = storage_path('framework/testing/interviews-update-'.uniqid());
    File::ensureDirectoryExists($tempDir);

    try {
        File::copy(base_path('content/profile.yaml'), $tempDir.'/profile.yaml');
        $updatedYaml = str_replace(
            'لقاء مع قناة اليمن اليوم',
            'لقاء محدّث مع قناة اليمن اليوم',
            (string) file_get_contents(base_path('content/interviews.yaml')),
        );
        file_put_contents($tempDir.'/interviews.yaml', $updatedYaml);

        $this->artisan('archive:sync', ['--path' => $tempDir])
            ->assertSuccessful();

        expect($catalog->interviews()[0]->title)->toBe('لقاء محدّث مع قناة اليمن اليوم');
    } finally {
        File::deleteDirectory($tempDir);
    }
});
