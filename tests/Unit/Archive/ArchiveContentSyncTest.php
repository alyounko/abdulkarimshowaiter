<?php

declare(strict_types=1);

use Src\Archive\Application\ArchiveContentBundle;
use Src\Archive\Application\ArchiveContentSync;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Application\Port\ContentSourceReader;
use Src\Archive\Domain\Article\Article;
use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\AuthorProfile\CareerStat;
use Src\Archive\Domain\AuthorProfile\CuratedQuote;
use Src\Archive\Domain\AuthorProfile\PortraitImage;
use Src\Archive\Domain\EditorialEssay\EditorialEssay;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Poetry\PoetryLetter;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;
use Src\Archive\Domain\ValueObject\ArchiveSlug;

function makeSampleArchiveBundle(): ArchiveContentBundle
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
        bodyHtml: '<p class="text-center"><strong>مقدمة</strong></p>',
        plainText: 'مقدمة',
    );

    $article = new Article(
        slug: new ArchiveSlug('al-fitnah'),
        title: 'الفتنة',
        bodyHtml: '<p>نص المقال.</p>',
        plainText: 'نص المقال.',
        excerpt: 'نص المقال.',
        normalizedSearchText: 'الفتنه نص المقال.',
        authorSignature: 'د.عبد الكريم الشويطر',
        sortOrder: 4,
        publishedAt: new DateTimeImmutable('2025-02-13 20:20:53'),
        legacySlugs: ['articles4'],
    );

    $essay = new EditorialEssay(
        slug: new ArchiveSlug('taqdimat'),
        title: 'تقديمات',
        contextualHub: EditorialEssayHub::Diwans,
        bodyHtml: '<p>تقديم للديوان.</p>',
        plainText: 'تقديم للديوان.',
        excerpt: 'تقديم للديوان.',
        normalizedSearchText: 'تقديمات تقديم للديوان.',
        publishedAt: new DateTimeImmutable('2025-02-22 05:59:01'),
        legacySlugs: ['%d8%aa%d9%82%d8%af%d9%8a%d9%85%d8%a7%d8%aa'],
    );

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

    return new ArchiveContentBundle($author, $policy, [$article], [$essay], [$letter]);
}

it('reads archive content, upserts it, and invalidates the catalog cache', function (): void {
    $bundle = makeSampleArchiveBundle();
    $readDirectories = [];
    $written = [];
    $invalidations = 0;

    $reader = new class($bundle, $readDirectories) implements ContentSourceReader
    {
        /** @param list<string> $readDirectories */
        public function __construct(
            private readonly ArchiveContentBundle $bundle,
            public array &$readDirectories,
        ) {}

        public function readArchiveContent(string $directory): ArchiveContentBundle
        {
            $this->readDirectories[] = $directory;

            return $this->bundle;
        }
    };

    $writer = new class($written) implements ArchiveContentWriter
    {
        /** @param list<ArchiveContentBundle> $written */
        public function __construct(public array &$written) {}

        public function upsertArchiveContent(ArchiveContentBundle $bundle): void
        {
            $this->written[] = $bundle;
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
        ->and($report->articlesSynced)->toBe(1)
        ->and($report->editorialEssaysSynced)->toBe(1)
        ->and($report->poetryLettersSynced)->toBe(1)
        ->and($report->sourceDirectory)->toBe('/archive/content')
        ->and($readDirectories)->toBe(['/archive/content'])
        ->and($written)->toHaveCount(1)
        ->and($written[0]->authorProfile->fullName)->toBe('د. عبد الكريم عبد الله الشويطر')
        ->and($written[0]->privacyPolicy->title)->toBe('سياسة الخصوصية')
        ->and($invalidations)->toBe(1);
});

it('accepts an explicit directory override when syncing', function (): void {
    $bundle = makeSampleArchiveBundle();
    $readDirectories = [];

    $reader = new class($bundle, $readDirectories) implements ContentSourceReader
    {
        /** @param list<string> $readDirectories */
        public function __construct(
            private readonly ArchiveContentBundle $bundle,
            public array &$readDirectories,
        ) {}

        public function readArchiveContent(string $directory): ArchiveContentBundle
        {
            $this->readDirectories[] = $directory;

            return $this->bundle;
        }
    };

    $writer = new class implements ArchiveContentWriter
    {
        public function upsertArchiveContent(ArchiveContentBundle $bundle): void {}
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
        public function readArchiveContent(string $directory): ArchiveContentBundle
        {
            throw new ContentSourceException('Missing profile.yaml');
        }
    };

    $writer = new class($writes) implements ArchiveContentWriter
    {
        public function __construct(public int &$writes) {}

        public function upsertArchiveContent(ArchiveContentBundle $bundle): void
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
