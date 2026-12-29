<?php

declare(strict_types=1);

use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Infrastructure\Content\FrontmatterParser;

it('parses YAML frontmatter and compiles Markdown body via CommonMark', function (): void {
    $raw = <<<'MD'
---
slug: new-hand-authored-essay
title: 'مقال جديد مكتوب بماركداون'
contextual_hub: literature
published_at: '2026-01-15 10:00:00'
legacy_slugs: []
---

## مقدمة

هذه فقرة مكتوبة بلغة **Markdown** مع قائمة:

- البند الأول
- البند الثاني
MD;

    $parser = new FrontmatterParser;
    $doc = $parser->parse($raw, isMarkdown: true, sourceName: 'new-hand-authored-essay.md');

    expect($doc->frontmatter['slug'])->toBe('new-hand-authored-essay')
        ->and($doc->frontmatter['title'])->toBe('مقال جديد مكتوب بماركداون')
        ->and($doc->bodyHtml)
        ->toContain('<h2>مقدمة</h2>')
        ->toContain('<strong>Markdown</strong>')
        ->toContain('<ul>')
        ->toContain('<li>البند الأول</li>');
});

it('preserves pre-cleaned semantic HTML in html files and in markdown files without corrupting tags', function (): void {
    $raw = <<<'HTML'
---
slug: taqdimat
title: 'تقديمات'
contextual_hub: diwans
---
<p class="text-center"><strong>تقديمات</strong></p>
<p>نص المقال مع شرطة عربي<span dir="ltr">-</span> هنا.</p>
<div class="article-author"><p class="text-center"><strong>د.عبد الكريم الشويطر</strong></p></div>
HTML;

    $parser = new FrontmatterParser;
    $htmlDoc = $parser->parse($raw, isMarkdown: false, sourceName: 'taqdimat.html');
    $mdDoc = $parser->parse($raw, isMarkdown: true, sourceName: 'taqdimat.md');

    expect($htmlDoc->bodyHtml)
        ->toContain('<p class="text-center"><strong>تقديمات</strong></p>')
        ->toContain('<span dir="ltr">-</span>')
        ->toContain('<div class="article-author">');

    expect($mdDoc->bodyHtml)
        ->toContain('<p class="text-center"><strong>تقديمات</strong></p>')
        ->toContain('<span dir="ltr">-</span>')
        ->toContain('<div class="article-author">');
});

it('rejects files missing valid YAML frontmatter fences', function (): void {
    $parser = new FrontmatterParser;

    expect(fn () => $parser->parse('<p>بدون مقدمة</p>', isMarkdown: false, sourceName: 'broken.html'))
        ->toThrow(ContentSourceException::class);
});

it('sanitizes unsafe links, event handlers, and embedded tags in hand-authored Markdown and HTML files', function (): void {
    $rawMd = <<<'MD'
---
slug: unsafe-markdown-test
title: 'مقال تجريبي'
---

فقرة مع <a href="javascript:alert(1)">رابط خطير</a> و <img src="x" onerror="alert(1)"> و <iframe src="https://evil.example"></iframe> و [رابط آمن](https://example.com).
MD;

    $parser = new FrontmatterParser;
    $doc = $parser->parse($rawMd, isMarkdown: true, sourceName: 'unsafe-markdown-test.md');

    expect($doc->bodyHtml)
        ->toContain('<a href="https://example.com">رابط آمن</a>')
        ->not->toContain('javascript:')
        ->not->toContain('onerror=')
        ->not->toContain('<iframe');
});
