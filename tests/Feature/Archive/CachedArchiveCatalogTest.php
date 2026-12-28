<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\CareerStatView;
use Src\Archive\Application\PrivacyPolicyView;
use Src\Archive\Infrastructure\Query\CachedArchiveCatalog;

it('caches both hits and misses and invalidates all entries via one monotonic version key', function (): void {
    $cache = new Repository(new ArrayStore);

    $inner = new class implements ArchiveCatalog
    {
        public int $authorCalls = 0;

        public int $privacyCalls = 0;

        public ?AuthorProfileView $author = null;

        public ?PrivacyPolicyView $policy = null;

        public function authorProfile(): ?AuthorProfileView
        {
            $this->authorCalls++;

            return $this->author;
        }

        public function privacyPolicy(): ?PrivacyPolicyView
        {
            $this->privacyCalls++;

            return $this->policy;
        }
    };

    $catalog = new CachedArchiveCatalog($inner, $cache);

    // Misses are cached via sentinel so repeated reads do not hit the database
    expect($catalog->authorProfile())->toBeNull()
        ->and($catalog->authorProfile())->toBeNull()
        ->and($inner->authorCalls)->toBe(1);

    expect($catalog->privacyPolicy())->toBeNull()
        ->and($catalog->privacyPolicy())->toBeNull()
        ->and($inner->privacyCalls)->toBe(1);

    // Populate inner source and invalidate version key
    $inner->author = new AuthorProfileView(
        fullName: 'د. عبد الكريم الشويطر',
        heroTitle: 'نبذة عن الدكتور',
        heroSubtitle: 'السيرة الذاتية',
        birthDate: '١٩٥٠/٧/٢٤',
        socialStatus: 'متزوج',
        biographyParagraphs: ['سيرة'],
        portraitFallbackPath: '/media/archive/author-portrait.png',
        portraitWebpPath: '/media/archive/author-portrait.webp',
        portraitAlt: 'صورة',
        curatedQuotes: ['اقتباس'],
        careerStats: [new CareerStatView('عاماً', 40, 'fas fa-pen-nib')],
    );

    $inner->policy = new PrivacyPolicyView(
        title: 'سياسة الخصوصية',
        subtitle: 'نحن نحمي معلوماتك الشخصية',
        description: 'وصف',
        bodyHtml: '<p>مقدمة</p>',
        plainText: 'مقدمة',
    );

    $catalog->invalidate();

    expect($cache->get(CachedArchiveCatalog::VERSION_KEY))->toBe(2)
        ->and($catalog->authorProfile()?->fullName)->toBe('د. عبد الكريم الشويطر')
        ->and($catalog->authorProfile()?->fullName)->toBe('د. عبد الكريم الشويطر')
        ->and($inner->authorCalls)->toBe(2)
        ->and($catalog->privacyPolicy()?->title)->toBe('سياسة الخصوصية')
        ->and($catalog->privacyPolicy()?->title)->toBe('سياسة الخصوصية')
        ->and($inner->privacyCalls)->toBe(2);

    $catalog->invalidate();
    expect($cache->get(CachedArchiveCatalog::VERSION_KEY))->toBe(3);
});
