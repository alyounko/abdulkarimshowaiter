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

it('reads profile content, upserts it, and invalidates the catalog cache', function (): void {
    $bundle = makeSampleProfileBundle();
    $readDirectories = [];
    $written = [];
    $invalidations = 0;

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
    };

    $writer = new class($written) implements ArchiveContentWriter
    {
        /** @param list<array{author: AuthorProfile, policy: PrivacyPolicy}> $written */
        public function __construct(public array &$written) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void
        {
            $this->written[] = ['author' => $authorProfile, 'policy' => $privacyPolicy];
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
        ->and($report->sourceDirectory)->toBe('/archive/content')
        ->and($readDirectories)->toBe(['/archive/content'])
        ->and($written)->toHaveCount(1)
        ->and($written[0]['author']->fullName)->toBe('د. عبد الكريم عبد الله الشويطر')
        ->and($written[0]['policy']->title)->toBe('سياسة الخصوصية')
        ->and($invalidations)->toBe(1);
});

it('accepts an explicit directory override when syncing', function (): void {
    $bundle = makeSampleProfileBundle();
    $readDirectories = [];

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
    };

    $writer = new class implements ArchiveContentWriter
    {
        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void {}
    };

    $invalidator = new class implements ArchiveCacheInvalidator
    {
        public function invalidate(): void {}
    };

    $sync = new ArchiveContentSync($reader, $writer, $invalidator, '/default/content');

    $report = $sync->sync('/custom/content');

    expect($report->sourceDirectory)->toBe('/custom/content')
        ->and($readDirectories)->toBe(['/custom/content']);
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
    };

    $writer = new class($writes) implements ArchiveContentWriter
    {
        public function __construct(public int &$writes) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void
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
