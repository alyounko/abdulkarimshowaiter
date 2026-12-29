<?php

declare(strict_types=1);

use Src\Archive\Domain\Text\ArabicTextNormalizer;

it('strips Arabic diacritics and tatweel while unifying alef, taa marbuta, and alef maqsura', function (): void {
    $input = 'حُسن الخَلْق وحُسن الخُلُق — العــدالة، إبُّ الجميلة، أَحمد، آفاق، ٱسم، محافظةٌ ومصطفىٰ';

    $normalized = ArabicTextNormalizer::normalize($input);

    expect($normalized)->toBe('حسن الخلق وحسن الخلق — العداله، اب الجميله، احمد، افاق، اسم، محافظه ومصطفي');
});

it('lowercases ASCII and collapses mixed whitespace including non-breaking spaces', function (): void {
    $input = "  Google\u{00A0}Analytics\n\t  في  \r\n   محافظة   إب  ";

    expect(ArabicTextNormalizer::normalize($input))->toBe('google analytics في محافظه اب');
});

it('handles short two-letter Arabic words cleanly for portable search', function (): void {
    expect(ArabicTextNormalizer::normalize('إبّ'))->toBe('اب')
        ->and(ArabicTextNormalizer::normalize('أُمّ'))->toBe('ام')
        ->and(ArabicTextNormalizer::normalize('   '))->toBe('');
});
