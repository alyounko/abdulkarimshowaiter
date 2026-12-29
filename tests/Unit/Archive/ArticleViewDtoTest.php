<?php

declare(strict_types=1);

use Src\Archive\Application\ArticleSummaryView;
use Src\Archive\Application\ArticleView;
use Src\Archive\Application\WritingCardView;
use Src\Archive\Application\WritingsPageView;

it('constructs ArticleSummaryView and ArticleView DTOs with author signature helpers', function (): void {
    $summary = new ArticleSummaryView(
        slug: 'yahya-ahmed-al-shuaibi',
        title: 'الفقيد يحيى أحمد الشعيبي',
        excerpt: 'وُلد في قرية طبيع...',
        sortOrder: 1,
        publishedDate: '2025/02/13',
        url: '/articles/yahya-ahmed-al-shuaibi',
    );

    expect($summary->slug)->toBe('yahya-ahmed-al-shuaibi')
        ->and($summary->sortOrder)->toBe(1)
        ->and($summary->publishedDate)->toBe('2025/02/13')
        ->and($summary->url)->toBe('/articles/yahya-ahmed-al-shuaibi');

    $embeddedArticle = new ArticleView(
        slug: 'mohammed-ali-al-rabadi',
        title: 'الأستاذ محمد علي الربادي',
        bodyHtml: '<p>نص المقال</p><div class="article-author"><p class="text-center"><strong>د.عبد الكريم الشويطر</strong></p></div>',
        excerpt: 'نص المقال',
        authorSignature: "د.عبد الكريم الشويطر\n6/2/2013م",
        publishedDate: '2025/02/13',
        sortOrder: 2,
    );

    expect($embeddedArticle->hasEmbeddedAuthorBlock())->toBeTrue()
        ->and($embeddedArticle->authorSignatureLines())->toBe(['د.عبد الكريم الشويطر', '6/2/2013م']);

    $markdownArticle = new ArticleView(
        slug: 'future-essay',
        title: 'مقال مستقبلي',
        bodyHtml: '<p>نص جديد</p>',
        excerpt: 'نص جديد',
        authorSignature: "د. عبد الكريم الشويطر\n\n2026/02/01",
        publishedDate: '2026/02/01',
        sortOrder: 31,
    );

    expect($markdownArticle->hasEmbeddedAuthorBlock())->toBeFalse()
        ->and($markdownArticle->authorSignatureLines())->toBe(['د. عبد الكريم الشويطر', '2026/02/01']);

    $unsignedArticle = new ArticleView(
        slug: 'gaza-events',
        title: 'أحداث غزة ومرحلة الفرز والافتراق',
        bodyHtml: '<p>نص</p>',
        excerpt: 'نص',
        authorSignature: null,
        publishedDate: '2025/02/13',
        sortOrder: 11,
    );

    expect($unsignedArticle->hasEmbeddedAuthorBlock())->toBeFalse()
        ->and($unsignedArticle->authorSignatureLines())->toBe([]);
});

it('constructs WritingCardView and WritingsPageView DTOs cleanly', function (): void {
    $articleCard = new WritingCardView(
        slug: 'ibb-between-past-and-present',
        title: 'مدينة إب بين الماضي والحاضر',
        excerpt: 'مقتطف من المقال...',
        publishedDate: '2025/02/20',
        url: '/articles/ibb-between-past-and-present',
        kind: 'article',
    );

    $essayCard = new WritingCardView(
        slug: 'dirasah-naqdiyah',
        title: 'دراسة نقدية',
        excerpt: 'مقتطف من الدراسة...',
        publishedDate: '2025/08/22',
        url: '/essays/dirasah-naqdiyah',
        kind: 'editorial_essay',
    );

    $page = new WritingsPageView(
        items: [$essayCard, $articleCard],
        page: 1,
        perPage: 12,
        total: 35,
        hasMore: true,
    );

    expect($page->items)->toHaveCount(2)
        ->and($page->items[0]->kind)->toBe('editorial_essay')
        ->and($page->items[0]->url)->toBe('/essays/dirasah-naqdiyah')
        ->and($page->items[1]->kind)->toBe('article')
        ->and($page->items[1]->url)->toBe('/articles/ibb-between-past-and-present')
        ->and($page->page)->toBe(1)
        ->and($page->perPage)->toBe(12)
        ->and($page->total)->toBe(35)
        ->and($page->hasMore)->toBeTrue();
});
