<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('renders the Interviews page at /interviews with all 8 verified cards, alternating layout, start_seconds, and video overlay', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $response = $this->get('/interviews');

    $response
        ->assertOk()
        ->assertSee('المقابلات المرئية', false)
        ->assertSee('أجرى د. عبد الكريم الشويطر عدداً من المقابلات المرئية أبرزها', false)
        ->assertSeeInOrder([
            'لقاء مع قناة اليمن اليوم',
            'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (1)',
            'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)',
            'مقابلة الأديب الطبيب الشاعر عبد الكريم الشويطر (3)',
            'مقابلة عن الغبار للطبيب عبد الكريم الشويطر',
            'مختارات من قصيدة إب الجميلة',
            'ألبوم مدينة.. اليمن-إب',
            'مقتطفات من قصيدة إب الجميلة للشاعر الدكتور عبدالكريم الشويطر',
        ], false)
        // Video #3 start offset propagation (both overlay data attribute and direct YouTube watch URL)
        ->assertSee('data-video-id="i3TO7dkGChQ" data-start-seconds="45"', false)
        ->assertSee('href="https://www.youtube.com/watch?v=i3TO7dkGChQ&amp;t=45s"', false)
        // Video #4 stripped legacy trailing Arabic typo
        ->assertSee('data-video-id="R4omI4bdb0U"', false)
        ->assertDontSee('R4omI4bdb0Uر', false)
        // Lazy YouTube thumbnails
        ->assertSee('src="https://img.youtube.com/vi/VchLP1GqaNY/hqdefault.jpg"', false)
        ->assertSee('src="https://img.youtube.com/vi/PwmfcpRjaa0/hqdefault.jpg"', false)
        ->assertSee('loading="lazy"', false)
        // Video overlay modal markup
        ->assertSee('id="video-overlay"', false)
        ->assertSee('id="video-iframe"', false)
        ->assertSee('id="video-close-btn"', false)
        // Navigation, canonical link, and home button
        ->assertSee('<link rel="canonical" href="http://localhost/interviews">', false)
        ->assertSee('class="nav-link active fw-bold" href="/interviews"', false)
        ->assertDontSee('class="nav-link active fw-bold" href="/"', false)
        ->assertSee('href="/" class="btn btn-gold', false)
        ->assertDontSee('href="index.php"', false);

    $html = (string) $response->getContent();

    // Exact alternating card counts (4 standard + 4 alt = 8 total)
    expect(substr_count($html, 'class="interview-card"'))->toBe(4)
        ->and(substr_count($html, 'class="interview-card interview-card--alt"'))->toBe(4)
        ->and(substr_count($html, 'class="interview-thumb"'))->toBe(8)
        ->and(substr_count($html, 'data-start-seconds='))->toBe(1)
        ->and($html)->toMatch('/\/build\/assets\/interviews-[^"]+\.css/')
        ->and($html)->toMatch('/\/build\/assets\/interviews-[^"]+\.js/');
});

it('excludes ?view= query parameter from canonical link on /interviews', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/interviews?view=desktop')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="http://localhost/interviews">', false);
});

it('serves cached interviews on /interviews until archive:sync invalidates the cache', function (): void {
    $this->artisan('archive:sync')->assertSuccessful();

    $this->get('/interviews')
        ->assertOk()
        ->assertSee('لقاء مع قناة اليمن اليوم', false);

    DB::table('archive_interviews')
        ->where('youtube_id', 'VchLP1GqaNY')
        ->update(['title' => 'تعديل مباشر على قاعدة البيانات']);

    $this->get('/interviews')
        ->assertOk()
        ->assertSee('لقاء مع قناة اليمن اليوم', false)
        ->assertDontSee('تعديل مباشر على قاعدة البيانات', false);
});

it('renders /interviews cleanly with HTTP 200 when no interviews are synced yet', function (): void {
    $this->get('/interviews')
        ->assertOk()
        ->assertSee('المقابلات المرئية', false)
        ->assertDontSee('class="interview-card"', false);
});
