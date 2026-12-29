<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\CareerStatView;
use Src\Archive\Application\InterviewView;
use Src\Archive\Application\PrivacyPolicyView;
use Src\Archive\Infrastructure\Query\CachedArchiveCatalog;

it('caches both hits and misses and invalidates all entries via one monotonic version key', function (): void {
    $cache = new Repository(new ArrayStore);

    $inner = new class implements ArchiveCatalog
    {
        public int $authorCalls = 0;

        public int $privacyCalls = 0;

        public int $interviewsCalls = 0;

        public ?AuthorProfileView $author = null;

        public ?PrivacyPolicyView $policy = null;

        /** @var list<InterviewView> */
        public array $interviews = [];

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

        public function interviews(): array
        {
            $this->interviewsCalls++;

            return $this->interviews;
        }
    };

    $catalog = new CachedArchiveCatalog($inner, $cache);

    // Misses and empty collections are cached so repeated reads do not hit the database
    expect($catalog->authorProfile())->toBeNull()
        ->and($catalog->authorProfile())->toBeNull()
        ->and($inner->authorCalls)->toBe(1);

    expect($catalog->privacyPolicy())->toBeNull()
        ->and($catalog->privacyPolicy())->toBeNull()
        ->and($inner->privacyCalls)->toBe(1);

    expect($catalog->interviews())->toBe([])
        ->and($catalog->interviews())->toBe([])
        ->and($inner->interviewsCalls)->toBe(1);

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

    $inner->interviews = [
        new InterviewView(
            youtubeId: 'i3TO7dkGChQ',
            title: 'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)',
            description: 'الجزء الثاني من المقابلة',
            startSeconds: 45,
            sortOrder: 3,
        ),
    ];

    $catalog->invalidate();

    expect($cache->get(CachedArchiveCatalog::VERSION_KEY))->toBe(2)
        ->and($catalog->authorProfile()?->fullName)->toBe('د. عبد الكريم الشويطر')
        ->and($catalog->authorProfile()?->fullName)->toBe('د. عبد الكريم الشويطر')
        ->and($inner->authorCalls)->toBe(2)
        ->and($catalog->privacyPolicy()?->title)->toBe('سياسة الخصوصية')
        ->and($catalog->privacyPolicy()?->title)->toBe('سياسة الخصوصية')
        ->and($inner->privacyCalls)->toBe(2)
        ->and($catalog->interviews())->toHaveCount(1)
        ->and($catalog->interviews()[0]->youtubeId)->toBe('i3TO7dkGChQ')
        ->and($inner->interviewsCalls)->toBe(2);

    $catalog->invalidate();
    expect($cache->get(CachedArchiveCatalog::VERSION_KEY))->toBe(3);
});
