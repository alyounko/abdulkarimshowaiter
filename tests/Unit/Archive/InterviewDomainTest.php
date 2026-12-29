<?php

declare(strict_types=1);

use Src\Archive\Application\InterviewView;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\Interview\YouTubeVideoId;

it('accepts valid 11-character YouTube video IDs including hyphens and underscores', function (string $validId): void {
    $videoId = new YouTubeVideoId($validId);

    expect($videoId->value)->toBe($validId)
        ->and((string) $videoId)->toBe($validId);
})->with([
    'standard alphanumeric' => ['VchLP1GqaNY'],
    'with underscore' => ['IWlOCrm_pjY'],
    'with hyphen' => ['abc-DEF_123'],
    'video 3' => ['i3TO7dkGChQ'],
    'video 4 fixed' => ['R4omI4bdb0U'],
    'video 5' => ['PwmfcpRjaa0'],
]);

it('rejects malformed YouTube video IDs including trailing Arabic typos and wrong lengths', function (string $invalidId): void {
    expect(fn (): YouTubeVideoId => new YouTubeVideoId($invalidId))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'legacy trailing Arabic ر typo' => ['R4omI4bdb0Uر'],
    'too short (10 chars)' => ['VchLP1GqaN'],
    'too long (12 chars)' => ['VchLP1GqaNYx'],
    'leading space' => [' VchLP1GqaNY'],
    'trailing space' => ['VchLP1GqaNY '],
    'contains query string' => ['VchLP1GqaNY&t=45s'],
    'contains full URL' => ['https://www.youtube.com/watch?v=VchLP1GqaNY'],
    'empty string' => [''],
    'non-ASCII Arabic characters' => ['مقابلة12345'],
]);

it('constructs a valid Interview entity and enforces invariants', function (): void {
    $interview = new Interview(
        youtubeId: new YouTubeVideoId('i3TO7dkGChQ'),
        title: '  مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)  ',
        description: '  الجزء الثاني من المقابلة مع الشاعر والطبيب الدكتور عبدالكريم الشويطر  ',
        startSeconds: 45,
        sortOrder: 3,
    );

    expect($interview->youtubeId->value)->toBe('i3TO7dkGChQ')
        ->and($interview->title)->toBe('مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)')
        ->and($interview->description)->toBe('الجزء الثاني من المقابلة مع الشاعر والطبيب الدكتور عبدالكريم الشويطر')
        ->and($interview->startSeconds)->toBe(45)
        ->and($interview->sortOrder)->toBe(3);

    $withoutOffset = new Interview(
        youtubeId: new YouTubeVideoId('VchLP1GqaNY'),
        title: 'لقاء مع قناة اليمن اليوم',
        description: 'لقاء مع د. عبد الكريم الشويطر على قناة اليمن اليوم',
        startSeconds: 0,
        sortOrder: 1,
    );

    expect($withoutOffset->startSeconds)->toBeNull();
});

it('rejects invalid Interview invariants', function (): void {
    expect(fn (): Interview => new Interview(
        youtubeId: new YouTubeVideoId('VchLP1GqaNY'),
        title: '   ',
        description: 'وصف',
        startSeconds: null,
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Interview => new Interview(
        youtubeId: new YouTubeVideoId('VchLP1GqaNY'),
        title: 'عنوان',
        description: '   ',
        startSeconds: null,
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Interview => new Interview(
        youtubeId: new YouTubeVideoId('VchLP1GqaNY'),
        title: 'عنوان',
        description: 'وصف',
        startSeconds: -5,
        sortOrder: 1,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): Interview => new Interview(
        youtubeId: new YouTubeVideoId('VchLP1GqaNY'),
        title: 'عنوان',
        description: 'وصف',
        startSeconds: null,
        sortOrder: 0,
    ))->toThrow(InvalidArgumentException::class);
});

it('formats InterviewView embed, watch, and thumbnail URLs with and without startSeconds', function (): void {
    $standard = new InterviewView(
        youtubeId: 'VchLP1GqaNY',
        title: 'لقاء مع قناة اليمن اليوم',
        description: 'لقاء مع د. عبد الكريم الشويطر على قناة اليمن اليوم',
        startSeconds: null,
        sortOrder: 1,
    );

    expect($standard->embedUrl())->toBe('https://www.youtube.com/embed/VchLP1GqaNY?autoplay=1&rel=0')
        ->and($standard->watchUrl())->toBe('https://www.youtube.com/watch?v=VchLP1GqaNY')
        ->and($standard->thumbnailUrl())->toBe('https://img.youtube.com/vi/VchLP1GqaNY/hqdefault.jpg');

    $withStart = new InterviewView(
        youtubeId: 'i3TO7dkGChQ',
        title: 'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)',
        description: 'الجزء الثاني من المقابلة',
        startSeconds: 45,
        sortOrder: 3,
    );

    expect($withStart->embedUrl())->toBe('https://www.youtube.com/embed/i3TO7dkGChQ?autoplay=1&rel=0&start=45')
        ->and($withStart->watchUrl())->toBe('https://www.youtube.com/watch?v=i3TO7dkGChQ&t=45s')
        ->and($withStart->thumbnailUrl())->toBe('https://img.youtube.com/vi/i3TO7dkGChQ/hqdefault.jpg');

    $withZeroStart = new InterviewView(
        youtubeId: 'R4omI4bdb0U',
        title: 'مقابلة الأديب الطبيب الشاعر عبد الكريم الشويطر (3)',
        description: 'الجزء الثالث',
        startSeconds: 0,
        sortOrder: 4,
    );

    expect($withZeroStart->embedUrl())->toBe('https://www.youtube.com/embed/R4omI4bdb0U?autoplay=1&rel=0')
        ->and($withZeroStart->watchUrl())->toBe('https://www.youtube.com/watch?v=R4omI4bdb0U');
});
