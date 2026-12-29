<?php

declare(strict_types=1);

namespace Src\Archive\Application\Import;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final class LegacyProseCatalogMap
{
    /**
     * Canonical semantic ASCII slugs keyed by legacy DB article slug.
     *
     * @var array<string, string>
     */
    private const ARTICLE_SLUGS = [
        'articles1' => 'yahya-ahmed-al-shuaibi',
        'articles2' => 'mohammed-ali-al-rabadi',
        'articles3' => 'adolescence-period',
        'articles4' => 'al-fitnah',
        'articles5' => 'al-musammayat',
        'articles6' => 'lyricism-in-poetry',
        'articles7' => 'wrong-choice-complex',
        'articles8' => 'al-hulul-wal-ittihad',
        'articles9' => 'genetic-origins',
        'articles10' => 'good-creation-and-character',
        'articles11' => 'gaza-events',
        'articles12' => 'sufism-and-mysticism',
        'articles13' => 'culture-of-arrival',
        'articles14' => 'al-uns-yanfajir',
        'articles15' => 'facebook-as-i-understood-it',
        'articles16' => 'the-new-letter',
        'articles17' => 'fierce-war',
        'articles18' => 'power-and-wealth',
        'articles19' => 'political-folly',
        'articles20' => 'atheist-ideas',
        'articles21' => 'poets-and-creators',
        'articles22' => 'epistemological-methodology-of-the-quran',
        'articles23' => 'why-the-military-returned',
        'articles24-2' => 'demagoguery',
        'articles25-2' => 'ibb-governorate-reserve',
        'articles26' => 'conscience',
        'articles27' => 'mohammed-ahmed-aboud-basalamah',
        'articles28' => 'yahya-al-showaiter-in-lines',
        'articles29' => 'colonization-of-the-future',
        'articles30' => 'ibb-between-past-and-present',
    ];

    /**
     * Canonical Editorial Essay metadata keyed by legacy WordPress post_id.
     *
     * @var array<int, array{slug: string, title: string, hub: EditorialEssayHub, aliases: list<string>}>
     */
    private const EDITORIAL_ESSAYS = [
        1060 => [
            'slug' => 'taqdimat',
            'title' => 'تقديمات',
            'hub' => EditorialEssayHub::Diwans,
            'aliases' => [
                '%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa',
                'تقديمات',
            ],
        ],
        1185 => [
            'slug' => 'muqaddimah-tarifiyah',
            'title' => 'مقدمة تعريفية',
            'hub' => EditorialEssayHub::Artworks,
            'aliases' => [
                '%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%aa%d8%b9%d8%b1%d9%8a%d9%81%d9%8a%d8%a9',
                'مقدمة-تعريفية',
            ],
        ],
        1194 => [
            'slug' => 'nubdhah-an-al-fannan',
            'title' => 'نبذة عن الفنان',
            'hub' => EditorialEssayHub::Artworks,
            'aliases' => [
                '%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86',
                'بذة-عن-الفنان',
                'نبذة-عن-الفنان',
                '%d9%86%d8%a8%d8%b0%d8%a9-%d8%b9%d9%86-%d8%a7%d9%84%d9%81%d9%86%d8%a7%d9%86',
            ],
        ],
        1200 => [
            'slug' => 'muqaddimat-al-mukhtarat',
            'title' => 'مقدمة المختارات',
            'hub' => EditorialEssayHub::Poems,
            'aliases' => [
                '%d9%85%d9%82%d8%af%d9%85%d8%a9-%d8%a7%d9%84%d9%85%d8%ae%d8%aa%d8%a7%d8%b1%d8%a7%d8%aa',
                'مقدمة-المختارات',
            ],
        ],
        1275 => [
            'slug' => 'dirasah-naqdiyah',
            'title' => 'دراسة نقدية',
            'hub' => EditorialEssayHub::Literature,
            'aliases' => [
                '%d8%af%d8%b1%d8%a7%d8%b3%d8%a9_%d9%86%d9%82%d8%af%d9%8a%d8%a9',
                'دراسة_نقدية',
                'دراسة-نقدية',
                '%d8%af%d8%b1%d8%a7%d8%b3%d8%a9-%d9%86%d9%82%d8%af%d9%8a%d8%a9',
            ],
        ],
    ];

    /**
     * Canonical Arabic alphabet order (1..26) matching the integer in poems(\d+).
     *
     * @var array<int, array{slug: string, letter_name: string}>
     */
    private const POETRY_LETTERS = [
        1 => ['slug' => 'alif', 'letter_name' => 'الألف'],
        2 => ['slug' => 'ba', 'letter_name' => 'الباء'],
        3 => ['slug' => 'ta', 'letter_name' => 'التاء'],
        4 => ['slug' => 'jim', 'letter_name' => 'الجيم'],
        5 => ['slug' => 'ha', 'letter_name' => 'الحاء'],
        6 => ['slug' => 'kha', 'letter_name' => 'الخاء'],
        7 => ['slug' => 'dal', 'letter_name' => 'الدال'],
        8 => ['slug' => 'dhal', 'letter_name' => 'الذال'],
        9 => ['slug' => 'ra', 'letter_name' => 'الراء'],
        10 => ['slug' => 'zay', 'letter_name' => 'الزاي'],
        11 => ['slug' => 'sin', 'letter_name' => 'السين'],
        12 => ['slug' => 'shin', 'letter_name' => 'الشين'],
        13 => ['slug' => 'sad', 'letter_name' => 'الصاد'],
        14 => ['slug' => 'dad', 'letter_name' => 'الضاد'],
        15 => ['slug' => 'taa', 'letter_name' => 'الطاء'],
        16 => ['slug' => 'zaa', 'letter_name' => 'الظاء'],
        17 => ['slug' => 'ayn', 'letter_name' => 'العين'],
        18 => ['slug' => 'ghayn', 'letter_name' => 'الغين'],
        19 => ['slug' => 'fa', 'letter_name' => 'الفاء'],
        20 => ['slug' => 'qaf', 'letter_name' => 'القاف'],
        21 => ['slug' => 'kaf', 'letter_name' => 'الكاف'],
        22 => ['slug' => 'lam', 'letter_name' => 'اللام'],
        23 => ['slug' => 'mim', 'letter_name' => 'الميم'],
        24 => ['slug' => 'nun', 'letter_name' => 'النون'],
        25 => ['slug' => 'haa', 'letter_name' => 'الهاء'],
        26 => ['slug' => 'waw', 'letter_name' => 'الواو'],
    ];

    /**
     * Parses canonical Article display titles and 1..30 order from the legacy `articles` hub (post_id=468).
     *
     * @return array<string, array{sort_order: int, title: string}>
     */
    public static function parseArticlesHubOrder(string $hubHtml): array
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8"><div>'.$hubHtml.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);
        $links = $xpath->query('//a[contains(@href, "slug=")]');
        if ($links === false) {
            return [];
        }

        $ordered = [];
        $order = 1;

        foreach ($links as $link) {
            if (! $link instanceof DOMElement) {
                continue;
            }

            $href = $link->getAttribute('href');
            if (preg_match('/slug=([^&#]+)/', $href, $slugMatch) !== 1) {
                continue;
            }

            $legacySlug = trim(rawurldecode($slugMatch[1]));
            $titleNode = $xpath->query('.//*[contains(@class, "article-card-title")]', $link);
            $titleItem = $titleNode !== false && $titleNode->length > 0 ? $titleNode->item(0) : null;
            $title = $titleItem instanceof DOMNode
                ? trim(preg_replace('/\s+/u', ' ', $titleItem->textContent) ?? '')
                : '';

            if ($legacySlug === '' || $title === '') {
                continue;
            }

            $ordered[$legacySlug] = [
                'sort_order' => $order,
                'title' => $title,
            ];
            $order++;
        }

        return $ordered;
    }

    public static function canonicalArticleSlug(string $legacySlug): string
    {
        if (isset(self::ARTICLE_SLUGS[$legacySlug])) {
            return self::ARTICLE_SLUGS[$legacySlug];
        }

        $fallback = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $legacySlug) ?? $legacySlug);

        return trim($fallback, '-');
    }

    /**
     * @return list<string>
     */
    public static function articleLegacyAliases(string $legacySlug): array
    {
        $aliases = [$legacySlug];

        if (preg_match('/^(articles\d+)-2$/', $legacySlug, $matches) === 1) {
            $aliases[] = $matches[1];
        }

        return $aliases;
    }

    /**
     * @return array{slug: string, title: string, hub: EditorialEssayHub, aliases: list<string>}
     */
    public static function editorialEssayMeta(int $postId): array
    {
        if (! isset(self::EDITORIAL_ESSAYS[$postId])) {
            throw new ContentSourceException(sprintf('Unknown Editorial Essay legacy post_id: %d', $postId));
        }

        return self::EDITORIAL_ESSAYS[$postId];
    }

    /**
     * @return array{sort_order: int, slug: string, letter_name: string, title: string, aliases: list<string>}
     */
    public static function poetryLetterMeta(string $legacySlug): array
    {
        if (preg_match('/^poems(\d+)(?:-2)?$/', $legacySlug, $matches) !== 1) {
            throw new ContentSourceException(sprintf('Unexpected legacy Poetry Letter slug: %s', $legacySlug));
        }

        $number = (int) $matches[1];

        if (! isset(self::POETRY_LETTERS[$number])) {
            throw new ContentSourceException(sprintf('Unsupported Poetry Letter index %d for slug %s.', $number, $legacySlug));
        }

        $meta = self::POETRY_LETTERS[$number];
        $aliases = [$legacySlug];
        $unsuffixed = 'poems'.$number;
        if ($legacySlug !== $unsuffixed) {
            $aliases[] = $unsuffixed;
        }

        return [
            'sort_order' => $number,
            'slug' => $meta['slug'],
            'letter_name' => $meta['letter_name'],
            'title' => 'حرف '.$meta['letter_name'],
            'aliases' => $aliases,
        ];
    }
}
