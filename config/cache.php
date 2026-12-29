<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Src\Archive\Application\ArticleSummaryView;
use Src\Archive\Application\ArticleView;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\CareerStatView;
use Src\Archive\Application\EditorialEssaySummaryView;
use Src\Archive\Application\EditorialEssayView;
use Src\Archive\Application\GalleryItemView;
use Src\Archive\Application\HomeHubCardView;
use Src\Archive\Application\HomePageView;
use Src\Archive\Application\InterviewView;
use Src\Archive\Application\PoetryLetterSummaryView;
use Src\Archive\Application\PoetryLetterView;
use Src\Archive\Application\PrivacyPolicyView;
use Src\Archive\Application\PublicationView;
use Src\Archive\Application\Redirect\LegacyRedirectMap;
use Src\Archive\Application\SitemapEntryView;
use Src\Archive\Application\WritingCardView;
use Src\Archive\Application\WritingsPageView;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Publication\PublicationType;

return [
    'default' => env('CACHE_STORE', 'database'),

    'stores' => [
        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/locks'),
        ],

        'failover' => [
            'driver' => 'failover',
            'stores' => [
                'database',
                'array',
            ],
        ],
    ],

    'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'archive')).'-cache-'),

    /*
    |--------------------------------------------------------------------------
    | Serializable Classes
    |--------------------------------------------------------------------------
    |
    | Only the immutable read-model DTOs and backed enums cached by the public
    | archive catalog and legacy redirect map are allowed to unserialize from
    | cache storage; every other class remains blocked.
    |
    */

    'serializable_classes' => [
        ArticleSummaryView::class,
        ArticleView::class,
        AuthorProfileView::class,
        CareerStatView::class,
        EditorialEssayHub::class,
        EditorialEssaySummaryView::class,
        EditorialEssayView::class,
        GalleryItemView::class,
        HomeHubCardView::class,
        HomePageView::class,
        InterviewView::class,
        LegacyRedirectMap::class,
        PoetryLetterSummaryView::class,
        PoetryLetterView::class,
        PrivacyPolicyView::class,
        PublicationType::class,
        PublicationView::class,
        SitemapEntryView::class,
        WritingCardView::class,
        WritingsPageView::class,
    ],
];
