<?php

declare(strict_types=1);

use Src\Archive\Domain\Search\ArabicSearchQuery;
use Src\Archive\Domain\Search\SearchExcerptBuilder;

it('normalizes Arabic diacritics, tatweel, alef forms, taa marbuta, and alef maqsura into deduplicated tokens', function (): void {
    $query = new ArabicSearchQuery('  الشِّعــر   إبّ  العدالة   مصطفىٰ   الشعر  ');

    expect($query->raw)->toBe('  الشِّعــر   إبّ  العدالة   مصطفىٰ   الشعر  ')
        ->and($query->normalized)->toBe('الشعر اب العداله مصطفي الشعر')
        ->and($query->tokens)->toBe(['الشعر', 'اب', 'العداله', 'مصطفي'])
        ->and($query->isSearchable())->toBeTrue();
});

it('treats empty, whitespace, diacritic-only, and single-character queries as non-searchable', function (string $input): void {
    $query = new ArabicSearchQuery($input);

    expect($query->isSearchable())->toBeFalse()
        ->and($query->likePatterns())->toBe([]);
})->with([
    'empty string' => [''],
    'spaces only' => ['    '],
    'tatweel and tashkeel only' => ["\u{0640}\u{064E}\u{064F}\u{0651}"],
    'single ASCII char' => ['a'],
    'single Arabic letter' => ['ش'],
    'single Arabic letter with diacritics' => ['أَ'],
    'single Arabic letter with tatweel' => ['بـــ'],
]);

it('accepts two-character Arabic words like إب and أم as searchable', function (string $input, string $expectedNormalized): void {
    $query = new ArabicSearchQuery($input);

    expect($query->isSearchable())->toBeTrue()
        ->and($query->normalized)->toBe($expectedNormalized)
        ->and($query->tokens)->toBe([$expectedNormalized]);
})->with([
    'ibb with hamza' => ['إب', 'اب'],
    'ibb with shadda' => ['إبّ', 'اب'],
    'umm with hamza and damma' => ['أُمّ', 'ام'],
    'two-letter plain' => ['يد', 'يد'],
]);

it('escapes SQL LIKE wildcard characters %, _, and backslash safely', function (): void {
    expect(ArabicSearchQuery::escapeLike('100%_test\\path'))->toBe('100\\%\\_test\\\\path')
        ->and(ArabicSearchQuery::escapeLike('%%'))->toBe('\\%\\%')
        ->and(ArabicSearchQuery::escapeLike('__'))->toBe('\\_\\_')
        ->and(ArabicSearchQuery::escapeLike('\\\\'))->toBe('\\\\\\\\');

    $query = new ArabicSearchQuery('50% _قصة\\أ');

    expect($query->likePatterns())->toBe([
        '%50\\%%',
        '%\\_قصه\\\\ا%',
    ]);
});

it('matches normalized text across all tokens and computes title match tiers accurately', function (): void {
    $query = new ArabicSearchQuery('محافظة إب');

    expect($query->matchesNormalizedText('محميه محافظه اب الطبيعيه'))->toBeTrue()
        ->and($query->matchesNormalizedText('اب هي محافظه خضراء'))->toBeTrue()
        ->and($query->matchesNormalizedText('محافظه فقط بدون المدينه'))->toBeFalse();

    expect($query->titleMatchTier('محمية محافظة إب'))->toBe(0)
        ->and($query->titleMatchTier('إب في قلب المحافظة'))->toBe(1)
        ->and($query->titleMatchTier('مدينة إب بين الماضي والحاضر'))->toBe(2)
        ->and($query->titleMatchTier('الغنائية في الشعر'))->toBe(3);
});

it('builds a clean ~200-char plain-text excerpt centered around diacritic-insensitive Arabic matches', function (): void {
    $prefix = str_repeat('كلمة عامة في بداية المقال الطويل جداً للتمهيد والمقدمة التاريخية ', 6);
    $matchSentence = 'وتُعدّ محافظة إبّ الخضراء عاصمة السياحة في اليمن بما تملكه من طبيعة خلابة.';
    $suffix = str_repeat(' وتفاصيل إضافية متتابعة في ختام النص الأدبي المطوّل', 6);
    $plainText = $prefix.$matchSentence.$suffix;

    $query = new ArabicSearchQuery('محافظه اب');
    $excerpt = SearchExcerptBuilder::aroundQuery($plainText, $query);

    expect($excerpt)->toContain('محافظة إبّ')
        ->and($excerpt)->toStartWith('...')
        ->and($excerpt)->toEndWith('...')
        ->and(mb_strlen($excerpt, 'UTF-8'))->toBeLessThanOrEqual(220);
});

it('returns short plain text unchanged and falls back to leading excerpt when match is title-only', function (): void {
    $short = 'نص قصير وواضح للمعاينة.';
    $query = new ArabicSearchQuery('موضوع غير موجود');

    expect(SearchExcerptBuilder::aroundQuery($short, $query))->toBe($short);

    $long = str_repeat('هذا نص طويل جداً يتحدث عن الأدب والتاريخ العربي المعاصر. ', 10);
    $fallback = SearchExcerptBuilder::aroundQuery($long, $query);

    expect($fallback)->not->toStartWith('...')
        ->and($fallback)->toEndWith('...')
        ->and(mb_strlen($fallback, 'UTF-8'))->toBeLessThanOrEqual(210);
});

it('never corrupts UTF-8 sequences when trimming Arabic punctuation adjacent to dammatan', function (): void {
    $text = str_repeat('كلمةٌ ', 45);
    $query = new ArabicSearchQuery('كلمه');

    $excerpt = SearchExcerptBuilder::aroundQuery($text, $query, 30);

    expect(mb_check_encoding($excerpt, 'UTF-8'))->toBeTrue()
        ->and(json_encode($excerpt, JSON_UNESCAPED_UNICODE))->not->toBeFalse();
});
