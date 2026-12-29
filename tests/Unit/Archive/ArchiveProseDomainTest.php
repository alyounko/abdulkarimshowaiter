<?php

declare(strict_types=1);

use Src\Archive\Domain\Article\Article;
use Src\Archive\Domain\EditorialEssay\EditorialEssay;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Poetry\PoetryLetter;
use Src\Archive\Domain\ValueObject\ArchiveSlug;

it('validates ArchiveSlug as lowercase ASCII kebab-case', function (): void {
    $slug = new ArchiveSlug('ibb-between-past-and-present');

    expect($slug->value)->toBe('ibb-between-past-and-present')
        ->and((string) $slug)->toBe('ibb-between-past-and-present')
        ->and($slug->equals(new ArchiveSlug('ibb-between-past-and-present')))->toBeTrue();

    expect(fn (): ArchiveSlug => new ArchiveSlug('UpperCase'))->toThrow(InvalidArgumentException::class);
    expect(fn (): ArchiveSlug => new ArchiveSlug('arabic-تقديمات'))->toThrow(InvalidArgumentException::class);
    expect(fn (): ArchiveSlug => new ArchiveSlug('has_underscore'))->toThrow(InvalidArgumentException::class);
    expect(fn (): ArchiveSlug => new ArchiveSlug(''))->toThrow(InvalidArgumentException::class);
});

it('constructs valid Article, EditorialEssay, and PoetryLetter domain entities and enforces prose invariants', function (): void {
    $article = new Article(
        slug: new ArchiveSlug('the-new-letter'),
        title: 'الحرف الجديد',
        bodyHtml: '<p>نص المقال.</p>',
        plainText: 'نص المقال.',
        excerpt: 'نص المقال.',
        normalizedSearchText: 'الحرف الجديد نص المقال.',
        authorSignature: 'د.عبد الكريم الشويطر',
        sortOrder: 16,
        publishedAt: new DateTimeImmutable('2025-02-13 21:47:02'),
        legacySlugs: ['articles16', 'articles16'],
    );

    expect($article->legacySlugs)->toBe(['articles16'])
        ->and($article->sortOrder)->toBe(16);

    $essay = new EditorialEssay(
        slug: new ArchiveSlug('taqdimat'),
        title: 'تقديمات',
        contextualHub: EditorialEssayHub::Diwans,
        bodyHtml: '<p class="text-center"><strong>تقديمات</strong></p>',
        plainText: 'تقديمات',
        excerpt: 'تقديمات',
        normalizedSearchText: 'تقديمات',
        publishedAt: new DateTimeImmutable('2025-02-22 05:59:01'),
        legacySlugs: ['%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa', 'تقديمات'],
    );

    expect($essay->contextualHub)->toBe(EditorialEssayHub::Diwans);

    $letter = new PoetryLetter(
        slug: new ArchiveSlug('alif'),
        letterName: 'الألف',
        title: 'حرف الألف',
        bodyHtml: '<pre class="poem-verse">بيت ** بيت</pre>',
        plainText: 'بيت ** بيت',
        normalizedSearchText: 'حرف الالف الالف بيت ** بيت',
        sortOrder: 1,
        legacySlugs: ['poems1'],
    );

    expect($letter->letterName)->toBe('الألف')
        ->and($letter->sortOrder)->toBe(1);

    expect(fn (): Article => new Article(
        slug: new ArchiveSlug('bad'),
        title: 'مقال',
        bodyHtml: '<p>https://abdulkarimshowaiter.wordpress.com/foo</p>',
        plainText: 'مقال',
        excerpt: 'مقال',
        normalizedSearchText: 'مقال',
        authorSignature: null,
        sortOrder: 1,
        publishedAt: null,
        legacySlugs: ['articles1'],
    ))->toThrow(InvalidArgumentException::class);
});
