<?php

declare(strict_types=1);

use Src\Archive\Domain\Text\ProseCleaningMode;
use Src\Archive\Domain\Text\WordPressHtmlCleaner;

function maxStrongDepth(string $html): int
{
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"><div id="measure-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();

    $root = $dom->getElementById('measure-root');
    if ($root === null) {
        return 0;
    }

    $walk = static function (DOMNode $node, int $depth) use (&$walk): int {
        $currentDepth = $node instanceof DOMElement && strtolower($node->tagName) === 'strong'
            ? $depth + 1
            : $depth;

        $max = $currentDepth;
        foreach ($node->childNodes as $child) {
            $max = max($max, $walk($child, $currentDepth));
        }

        return $max;
    };

    return $walk($root, 0);
}

it('strips Gutenberg comments, empty/styled buttons, spacers, and inline styles while preserving verse blocks', function (): void {
    $raw = <<<'HTML'
<!-- wp:block {"ref":511} /-->
<!-- wp:buttons -->
<div class="wp-block-buttons has-custom-font-size" style="border-style:none;border-width:0px;border-radius:0px">
<div class="wp-block-button wp-block-button__width-50"></div>
</div>
<!-- /wp:buttons -->
<!-- wp:paragraph {"align":"center","fontSize":"x-large"} -->
<p class="has-text-align-center has-x-large-font-size" style="text-align: center">ت</p>
<!-- /wp:paragraph -->
<!-- wp:verse {"textAlign":"center","fontSize":"large"} -->
<pre class="wp-block-verse has-text-align-center has-large-font-size">أتوبُ إليكَ يا رحمنُ ممَّا ** جنيتُ وقد تكاثرتِ الذنوبُ<br><br>وأما عن هوى ليلى وتركي ** زيارتَها فإني لا أتوبُ</pre>
<!-- /wp:verse -->
<!-- wp:spacer -->
<div style="height:100px" aria-hidden="true" class="wp-block-spacer"></div>
<!-- /wp:spacer -->
<br>
HTML;

    $cleaner = new WordPressHtmlCleaner;
    $cleaned = $cleaner->clean($raw, ProseCleaningMode::PoetryLetter);

    expect($cleaned->bodyHtml)
        ->not->toContain('<!-- wp:')
        ->not->toContain('wp-block-buttons')
        ->not->toContain('wp-block-spacer')
        ->not->toContain('style=')
        ->not->toContain('has-x-large-font-size')
        ->toContain('<p class="text-center">ت</p>')
        ->toContain('<pre class="poem-verse">أتوبُ إليكَ يا رحمنُ ممَّا ** جنيتُ وقد تكاثرتِ الذنوبُ')
        ->and(str_ends_with(trim($cleaned->bodyHtml), '<br>'))->toBeFalse()
        ->and($cleaned->plainText)->toContain('أتوبُ إليكَ يا رحمنُ')
        ->and($cleaned->normalizedSearchText)->toContain('اتوب اليك يا رحمن');
});

it('collapses 85-deep nested strong and b tags and merges adjacent strong tags to max depth 1', function (): void {
    $deep = str_repeat('<strong>', 85).'بيت شعر عميق'.str_repeat('</strong>', 85);
    $raw = '<p class="has-text-align-right">'.$deep.'</p>'
        .'<p class="has-text-align-center"><b>م</b><strong>2009</strong><strong> </strong><strong>/</strong><strong> </strong><strong>5</strong><strong></strong></p>';

    $cleaner = new WordPressHtmlCleaner;
    $cleaned = $cleaner->clean($raw, ProseCleaningMode::EditorialEssay);

    expect(maxStrongDepth($cleaned->bodyHtml))->toBeLessThanOrEqual(1)
        ->and($cleaned->bodyHtml)->not->toContain('<b>')
        ->and($cleaned->bodyHtml)->not->toContain('<strong></strong>')
        ->and($cleaned->bodyHtml)->toContain('<strong>بيت شعر عميق</strong>')
        ->and($cleaned->bodyHtml)->toContain('<strong>م2009 / 5</strong>');
});

it('preserves ordered and unordered lists, unwraps mark tags, and wraps RTL dashes', function (): void {
    $raw = <<<'HTML'
<!-- wp:paragraph -->
<p class="has-text-align-right has-x-large-font-size">هذا نص عربي- مع <mark style="background-color:rgba(0,0,0,0)" class="has-inline-color">تمييز</mark> و<strong>عنوان-</strong></p>
<!-- /wp:paragraph -->
<!-- wp:list {"ordered":true} -->
<ol class="wp-block-list"><li>البند الأول</li><li>البند الثاني</li></ol>
<!-- /wp:list -->
<!-- wp:list -->
<ul class="wp-block-list"><li>نقطة فرعية</li></ul>
<!-- /wp:list -->
HTML;

    $cleaner = new WordPressHtmlCleaner;
    $cleaned = $cleaner->clean($raw, ProseCleaningMode::Article);

    expect($cleaned->bodyHtml)
        ->toContain('<ol><li>البند الأول</li><li>البند الثاني</li></ol>')
        ->toContain('<ul><li>نقطة فرعية</li></ul>')
        ->not->toContain('<mark')
        ->toContain('تمييز')
        ->toContain('عربي<span dir="ltr">-</span>')
        ->toContain('<strong>عنوان<span dir="ltr">-</span></strong>');
});

it('extracts and wraps trailing centered article author signature and date without swallowing body closing lines', function (): void {
    $raw = <<<'HTML'
<!-- wp:buttons -->
<div class="wp-block-buttons"><div class="wp-block-button"><a href="http://abdulkarimshowaiter.wordpress.com/articles/">عودة</a></div></div>
<!-- /wp:buttons -->
<p class="has-text-align-right has-x-large-font-size">فقرة من المقال.</p>
<p class="has-text-align-center has-x-large-font-size">والله من وراء القصد</p>
<p class="has-text-align-center has-x-large-font-size"><strong>د.عبد الكريم الشويطر<br></strong></p>
<p class="has-text-align-center has-x-large-font-size"><br>م<strong>5/3/2013</strong></p>
<!-- wp:block {"ref":512} /-->
HTML;

    $cleaner = new WordPressHtmlCleaner;
    $cleaned = $cleaner->clean($raw, ProseCleaningMode::Article);

    expect($cleaned->bodyHtml)
        ->not->toContain('wordpress.com')
        ->toContain('<p class="text-center">والله من وراء القصد</p><div class="article-author">')
        ->toContain('<div class="article-author"><p class="text-center"><strong>د.عبد الكريم الشويطر</strong></p><p class="text-center">م<strong>5/3/2013</strong></p></div>')
        ->and($cleaned->authorSignature)->toBe("د.عبد الكريم الشويطر\nم5/3/2013");
});

it('rejects leftover wordpress.com or abdulkarymalshowaiter.com URLs outside stripped button blocks', function (): void {
    $raw = '<p>زر موقعنا على <a href="http://abdulkarymalshowaiter.com/foo">الرابط</a></p>';

    $cleaner = new WordPressHtmlCleaner;

    expect(fn () => $cleaner->clean($raw, ProseCleaningMode::Article))
        ->toThrow(InvalidArgumentException::class);
});

it('allows only safe href schemes and strips unsafe links, inline event handlers, and dangerous embedded tags', function (): void {
    $raw = <<<'HTML'
<p>
  <a href="https://example.com/safe" onclick="alert(1)">رابط آمن</a>
  <a href="http://example.com/http">رابط عادي</a>
  <a href="mailto:reader@example.com">بريد</a>
  <a href="/about">عن المؤلف</a>
  <a href="#section-1">قسم</a>
  <a href="javascript:alert(1)">رابط خبيث</a>
  <a href="  JaVaScRiPt:alert(2)">رابط خبيث مشوش</a>
  <a href="data:text/html,<script>alert(1)</script>">بيانات خبيثة</a>
  <a href="vbscript:msgbox(1)">في بي سكريبت</a>
  <a href="//evil.example/hijack">رابط بروتوكول نسبي</a>
</p>
<p>نص مع <img src="x" onerror="alert(1)" onload="alert(2)"> صورة خبيثة.</p>
<iframe src="https://evil.example/embed"></iframe>
<object data="evil.swf"></object>
<embed src="evil.swf">
<style>body { display: none; }</style>
HTML;

    $cleaner = new WordPressHtmlCleaner;
    $cleaned = $cleaner->clean($raw, ProseCleaningMode::Article);

    expect($cleaned->bodyHtml)
        ->toContain('<a href="https://example.com/safe">رابط آمن</a>')
        ->toContain('<a href="http://example.com/http">رابط عادي</a>')
        ->toContain('<a href="mailto:reader@example.com">بريد</a>')
        ->toContain('<a href="/about">عن المؤلف</a>')
        ->toContain('<a href="#section-1">قسم</a>')
        ->toContain('رابط خبيث')
        ->toContain('رابط خبيث مشوش')
        ->not->toContain('javascript:')
        ->not->toContain('JaVaScRiPt:')
        ->not->toContain('data:text/html')
        ->not->toContain('vbscript:')
        ->not->toContain('//evil.example')
        ->not->toContain('onclick=')
        ->not->toContain('onerror=')
        ->not->toContain('onload=')
        ->not->toContain('<iframe')
        ->not->toContain('<object')
        ->not->toContain('<embed')
        ->not->toContain('<style');
});
