<?php

declare(strict_types=1);

use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\AuthorProfile\CareerStat;
use Src\Archive\Domain\AuthorProfile\CuratedQuote;
use Src\Archive\Domain\AuthorProfile\PortraitImage;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;
use Src\Archive\Domain\Text\HtmlPlainTextExtractor;

it('constructs a valid AuthorProfile with quotes, stats, portrait, and biography paragraphs', function (): void {
    $profile = new AuthorProfile(
        fullName: 'د. عبد الكريم عبد الله الشويطر',
        heroTitle: 'نبذة عن الدكتور',
        heroSubtitle: 'السيرة الذاتية للدكتور عبد الكريم الشويطر',
        birthDate: '١٩٥٠/٧/٢٤',
        socialStatus: 'متزوج وأب لأربعة أبناء وثلاث بنات',
        biographyParagraphs: [
            'تلقى علومه الأساسية في مدينة إب والثانوية في القاهرة وتعز.',
        ],
        portrait: new PortraitImage(
            fallbackPath: '/media/archive/author-portrait.png',
            webpPath: '/media/archive/author-portrait.webp',
            alt: 'د. عبد الكريم عبد الله الشويطر',
        ),
        curatedQuotes: [
            new CuratedQuote('لغتنا العربية هي كائن حي'),
        ],
        careerStats: [
            new CareerStat(label: 'عاماً من الإبداع', value: 40, icon: 'fas fa-pen-nib'),
        ],
    );

    expect($profile->fullName)->toBe('د. عبد الكريم عبد الله الشويطر')
        ->and($profile->biographyParagraphs)->toHaveCount(1)
        ->and($profile->portrait->fallbackPath)->toBe('/media/archive/author-portrait.png')
        ->and($profile->portrait->webpPath)->toBe('/media/archive/author-portrait.webp')
        ->and($profile->curatedQuotes[0]->text)->toBe('لغتنا العربية هي كائن حي')
        ->and($profile->careerStats[0]->value)->toBe(40);
});

it('rejects invalid AuthorProfile invariants', function (): void {
    expect(fn (): CareerStat => new CareerStat(label: 'كتاب', value: -1, icon: 'fas fa-book'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn (): CuratedQuote => new CuratedQuote('   '))
        ->toThrow(InvalidArgumentException::class);

    expect(fn (): PortraitImage => new PortraitImage(
        fallbackPath: 'relative/path.png',
        webpPath: '/media/archive/author-portrait.webp',
        alt: 'Author',
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): AuthorProfile => new AuthorProfile(
        fullName: 'د. عبد الكريم الشويطر',
        heroTitle: 'نبذة عن الدكتور',
        heroSubtitle: 'السيرة الذاتية',
        birthDate: '١٩٥٠/٧/٢٤',
        socialStatus: 'متزوج',
        biographyParagraphs: [],
        portrait: new PortraitImage('/media/archive/author-portrait.png', '/media/archive/author-portrait.webp', 'Author'),
        curatedQuotes: [new CuratedQuote('اقتباس')],
        careerStats: [new CareerStat('عاماً', 40, 'fas fa-pen-nib')],
    ))->toThrow(InvalidArgumentException::class);
});

it('constructs a clean PrivacyPolicy and extracts readable plain text', function (): void {
    $html = '<p class="has-text-align-center"><strong>مقدمة</strong></p>'
        .'<p class="has-text-align-center">نحن في موقع <strong>عبدالكريم الشويطر</strong> نلتزم بحماية خصوصيتك.</p>';

    $plainText = HtmlPlainTextExtractor::extract($html);

    $policy = new PrivacyPolicy(
        title: 'سياسة الخصوصية',
        subtitle: 'نحن نحمي معلوماتك الشخصية',
        description: 'إليك كيف نجمع البيانات، نستخدمها، ونحافظ عليها بأمان.',
        bodyHtml: $html,
        plainText: $plainText,
    );

    expect($policy->title)->toBe('سياسة الخصوصية')
        ->and($policy->plainText)->toBe('مقدمة نحن في موقع عبدالكريم الشويطر نلتزم بحماية خصوصيتك.');
});

it('rejects uncleaned Gutenberg comments or script tags in PrivacyPolicy bodyHtml', function (): void {
    expect(fn (): PrivacyPolicy => new PrivacyPolicy(
        title: 'سياسة الخصوصية',
        subtitle: 'نحن نحمي معلوماتك الشخصية',
        description: 'وصف',
        bodyHtml: '<!-- wp:paragraph --><p>نص</p><!-- /wp:paragraph -->',
        plainText: 'نص',
    ))->toThrow(InvalidArgumentException::class);

    expect(fn (): PrivacyPolicy => new PrivacyPolicy(
        title: 'سياسة الخصوصية',
        subtitle: 'نحن نحمي معلوماتك الشخصية',
        description: 'وصف',
        bodyHtml: '<p>نص</p><script>alert(1)</script>',
        plainText: 'نص',
    ))->toThrow(InvalidArgumentException::class);
});
