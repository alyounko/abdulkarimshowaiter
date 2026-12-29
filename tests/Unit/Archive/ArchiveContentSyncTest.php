<?php

declare(strict_types=1);

use Src\Archive\Application\ArchiveContentSync;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Application\Port\ContentSourceReader;
use Src\Archive\Application\ProfileContentBundle;
use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\AuthorProfile\CareerStat;
use Src\Archive\Domain\AuthorProfile\CuratedQuote;
use Src\Archive\Domain\AuthorProfile\PortraitImage;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\Interview\YouTubeVideoId;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;

function makeSampleProfileBundle(): ProfileContentBundle
{
    $author = new AuthorProfile(
        fullName: 'د. عبد الكريم عبد الله الشويطر',
        heroTitle: 'نبذة عن الدكتور',
        heroSubtitle: 'السيرة الذاتية للدكتور عبد الكريم الشويطر',
        birthDate: '١٩٥٠/٧/٢٤',
        socialStatus: 'متزوج وأب لأربعة أبناء وثلاث بنات',
        biographyParagraphs: ['تلقى علومه الأساسية في مدينة إب.'],
        portrait: new PortraitImage(
            fallbackPath: '/media/archive/author-portrait.png',
            webpPath: '/media/archive/author-portrait.webp',
            alt: 'د. عبد الكريم عبد الله الشويطر',
        ),
        curatedQuotes: [new CuratedQuote('لغتنا العربية هي كائن حي')],
        careerStats: [new CareerStat('عاماً من الإبداع', 40, 'fas fa-pen-nib')],
    );

    $policy = new PrivacyPolicy(
        title: 'سياسة الخصوصية',
        subtitle: 'نحن نحمي معلوماتك الشخصية',
        description: 'إليك كيف نجمع البيانات، نستخدمها، ونحافظ عليها بأمان.',
        bodyHtml: '<p class="has-text-align-center"><strong>مقدمة</strong></p>',
        plainText: 'مقدمة',
    );

    return new ProfileContentBundle($author, $policy);
}

/**
 * @return list<Interview>
 */
function makeSampleInterviews(): array
{
    return [
        new Interview(
            youtubeId: new YouTubeVideoId('VchLP1GqaNY'),
            title: 'لقاء مع قناة اليمن اليوم',
            description: 'لقاء مع د. عبد الكريم الشويطر على قناة اليمن اليوم',
            startSeconds: null,
            sortOrder: 1,
        ),
        new Interview(
            youtubeId: new YouTubeVideoId('i3TO7dkGChQ'),
            title: 'مقابلة الأديب الشاعر والطبيب عبدالكريم الشويطر (2)',
            description: 'الجزء الثاني من المقابلة',
            startSeconds: 45,
            sortOrder: 2,
        ),
    ];
}

it('reads profile content and interviews, persists them, and invalidates the catalog cache', function (): void {
    $bundle = makeSampleProfileBundle();
    $interviews = makeSampleInterviews();
    $readDirectories = [];
    $writtenProfiles = [];
    $writtenInterviews = [];
    $invalidations = 0;

    $reader = new class($bundle, $interviews, $readDirectories) implements ContentSourceReader
    {
        /**
         * @param  list<Interview>|null  $interviews
         * @param  list<string>  $readDirectories
         */
        public function __construct(
            private readonly ProfileContentBundle $bundle,
            private readonly ?array $interviews,
            public array &$readDirectories,
        ) {}

        public function readProfileContent(string $directory): ProfileContentBundle
        {
            $this->readDirectories[] = $directory;

            return $this->bundle;
        }

        public function readInterviews(string $directory): ?array
        {
            return $this->interviews;
        }
    };

    $writer = new class($writtenProfiles, $writtenInterviews) implements ArchiveContentWriter
    {
        /**
         * @param  list<array{author: AuthorProfile, policy: PrivacyPolicy}>  $writtenProfiles
         * @param  list<list<Interview>>  $writtenInterviews
         */
        public function __construct(
            public array &$writtenProfiles,
            public array &$writtenInterviews,
        ) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void
        {
            $this->writtenProfiles[] = ['author' => $authorProfile, 'policy' => $privacyPolicy];
        }

        public function syncInterviews(array $interviews): void
        {
            $this->writtenInterviews[] = $interviews;
        }
    };

    $invalidator = new class($invalidations) implements ArchiveCacheInvalidator
    {
        public function __construct(public int &$invalidations) {}

        public function invalidate(): void
        {
            $this->invalidations++;
        }
    };

    $sync = new ArchiveContentSync($reader, $writer, $invalidator, '/archive/content');

    $report = $sync->sync();

    expect($report->authorProfileSynced)->toBeTrue()
        ->and($report->privacyPolicySynced)->toBeTrue()
        ->and($report->interviewsSynced)->toBe(2)
        ->and($report->sourceDirectory)->toBe('/archive/content')
        ->and($readDirectories)->toBe(['/archive/content'])
        ->and($writtenProfiles)->toHaveCount(1)
        ->and($writtenProfiles[0]['author']->fullName)->toBe('د. عبد الكريم عبد الله الشويطر')
        ->and($writtenProfiles[0]['policy']->title)->toBe('سياسة الخصوصية')
        ->and($writtenInterviews)->toHaveCount(1)
        ->and($writtenInterviews[0])->toHaveCount(2)
        ->and($invalidations)->toBe(1);
});

it('accepts an explicit directory override and skips interview persistence when interviews source is absent', function (): void {
    $bundle = makeSampleProfileBundle();
    $readDirectories = [];
    $interviewWrites = 0;

    $reader = new class($bundle, $readDirectories) implements ContentSourceReader
    {
        /** @param list<string> $readDirectories */
        public function __construct(
            private readonly ProfileContentBundle $bundle,
            public array &$readDirectories,
        ) {}

        public function readProfileContent(string $directory): ProfileContentBundle
        {
            $this->readDirectories[] = $directory;

            return $this->bundle;
        }

        public function readInterviews(string $directory): ?array
        {
            return null;
        }
    };

    $writer = new class($interviewWrites) implements ArchiveContentWriter
    {
        public function __construct(public int &$interviewWrites) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void {}

        public function syncInterviews(array $interviews): void
        {
            $this->interviewWrites++;
        }
    };

    $invalidator = new class implements ArchiveCacheInvalidator
    {
        public function invalidate(): void {}
    };

    $sync = new ArchiveContentSync($reader, $writer, $invalidator, '/default/content');

    $report = $sync->sync('/custom/content');

    expect($report->sourceDirectory)->toBe('/custom/content')
        ->and($report->interviewsSynced)->toBe(0)
        ->and($readDirectories)->toBe(['/custom/content'])
        ->and($interviewWrites)->toBe(0);
});

it('does not write or invalidate cache when reading content fails', function (): void {
    $writes = 0;
    $invalidations = 0;

    $reader = new class implements ContentSourceReader
    {
        public function readProfileContent(string $directory): ProfileContentBundle
        {
            throw new ContentSourceException('Missing profile.yaml');
        }

        public function readInterviews(string $directory): ?array
        {
            return null;
        }
    };

    $writer = new class($writes) implements ArchiveContentWriter
    {
        public function __construct(public int &$writes) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void
        {
            $this->writes++;
        }

        public function syncInterviews(array $interviews): void
        {
            $this->writes++;
        }
    };

    $invalidator = new class($invalidations) implements ArchiveCacheInvalidator
    {
        public function __construct(public int &$invalidations) {}

        public function invalidate(): void
        {
            $this->invalidations++;
        }
    };

    $sync = new ArchiveContentSync($reader, $writer, $invalidator, '/archive/content');

    expect(fn () => $sync->sync())->toThrow(ContentSourceException::class, 'Missing profile.yaml');
    expect($writes)->toBe(0)
        ->and($invalidations)->toBe(0);
});

it('does not write profile content or invalidate cache when reading interviews fails', function (): void {
    $bundle = makeSampleProfileBundle();
    $writes = 0;
    $invalidations = 0;

    $reader = new class($bundle) implements ContentSourceReader
    {
        public function __construct(private readonly ProfileContentBundle $bundle) {}

        public function readProfileContent(string $directory): ProfileContentBundle
        {
            return $this->bundle;
        }

        public function readInterviews(string $directory): ?array
        {
            throw new ContentSourceException('Invalid YouTube ID in interviews.yaml');
        }
    };

    $writer = new class($writes) implements ArchiveContentWriter
    {
        public function __construct(public int &$writes) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void
        {
            $this->writes++;
        }

        public function syncInterviews(array $interviews): void
        {
            $this->writes++;
        }
    };

    $invalidator = new class($invalidations) implements ArchiveCacheInvalidator
    {
        public function __construct(public int &$invalidations) {}

        public function invalidate(): void
        {
            $this->invalidations++;
        }
    };

    $sync = new ArchiveContentSync($reader, $writer, $invalidator, '/archive/content');

    expect(fn () => $sync->sync())->toThrow(ContentSourceException::class, 'Invalid YouTube ID in interviews.yaml');
    expect($writes)->toBe(0)
        ->and($invalidations)->toBe(0);
});
