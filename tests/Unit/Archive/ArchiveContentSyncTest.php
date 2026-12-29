<?php

declare(strict_types=1);

use Src\Archive\Application\ArchiveContentSync;
use Src\Archive\Application\Exception\ContentSourceException;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Application\Port\ContentSourceReader;
use Src\Archive\Application\ProfileContentBundle;
use Src\Archive\Application\PublicationView;
use Src\Archive\Domain\AuthorProfile\AuthorProfile;
use Src\Archive\Domain\AuthorProfile\CareerStat;
use Src\Archive\Domain\AuthorProfile\CuratedQuote;
use Src\Archive\Domain\AuthorProfile\PortraitImage;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\Interview\YouTubeVideoId;
use Src\Archive\Domain\PrivacyPolicy\PrivacyPolicy;
use Src\Archive\Domain\Publication\CoverImage;
use Src\Archive\Domain\Publication\Publication;
use Src\Archive\Domain\Publication\PublicationType;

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

/** @return list<Publication> */
function makeSamplePublications(): array
{
    return [
        new Publication(
            slug: 'mahrajan-al-huruf',
            type: PublicationType::Book,
            title: 'مهرجان الحروف',
            cover: new CoverImage(
                fallbackPath: '/media/publications/mahrajan-al-huruf-cover.png',
                webpPath: '/media/publications/mahrajan-al-huruf-cover.webp',
                width: 752,
                height: 1080,
            ),
            pdfPath: '/media/publications/mahrajan-al-huruf.pdf',
            pdfSizeBytes: 1762864,
            legacyPdfPath: '2025/02/d8b1d988d8a7d98ad8a9-d985d987d8b1d8acd8a7d986-d8a7d984d8add8b1d988d981.pdf',
            sortOrder: 1,
        ),
        new Publication(
            slug: 'hiwariyah-shiriyah',
            type: PublicationType::Diwan,
            title: 'حوارية شعرية',
            cover: new CoverImage(
                fallbackPath: '/media/publications/hiwariyah-shiriyah-cover.jpg',
                webpPath: '/media/publications/hiwariyah-shiriyah-cover.webp',
                width: 560,
                height: 420,
            ),
            pdfPath: '/media/publications/hiwariyah-shiriyah.pdf',
            pdfSizeBytes: 503486,
            legacyPdfPath: '2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf',
            sortOrder: 5,
        ),
    ];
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

it('reads profile, publication, gallery, and interview content, persists them, and invalidates the catalog cache', function (): void {
    $bundle = makeSampleProfileBundle();
    $publications = makeSamplePublications();
    $sampleArtwork = new GalleryItem(
        collection: GalleryCollection::Artwork,
        slug: 'artwork-01',
        label: 'لوحة 1',
        imagePath: '/media/artworks/artwork-01.png',
        webpPath: '/media/artworks/artwork-01.webp',
        sortOrder: 1,
    );
    $samplePortrait = new GalleryItem(
        collection: GalleryCollection::AiPortrait,
        slug: 'portrait-01',
        label: 'بورتريه 1',
        imagePath: '/media/ai-portraits/portrait-01.png',
        webpPath: '/media/ai-portraits/portrait-01.webp',
        sortOrder: 1,
    );
    $interviews = makeSampleInterviews();

    $readDirectories = [];
    $writtenProfiles = [];
    $writtenPublications = [];
    $writtenGalleries = [];
    $writtenInterviews = [];
    $invalidations = 0;

    $reader = new class($bundle, $publications, [$sampleArtwork], [$samplePortrait], $interviews, $readDirectories) implements ContentSourceReader
    {
        /**
         * @param  list<Publication>  $publications
         * @param  list<GalleryItem>  $artworks
         * @param  list<GalleryItem>  $portraits
         * @param  list<Interview>|null  $interviews
         * @param  list<string>  $readDirectories
         */
        public function __construct(
            private readonly ProfileContentBundle $bundle,
            private readonly array $publications,
            private readonly array $artworks,
            private readonly array $portraits,
            private readonly ?array $interviews,
            public array &$readDirectories,
        ) {}

        public function readProfileContent(string $directory): ProfileContentBundle
        {
            $this->readDirectories[] = $directory;

            return $this->bundle;
        }

        public function readPublications(string $directory): ?array
        {
            return $this->publications;
        }

        public function readGalleryItems(string $directory, GalleryCollection $collection): ?array
        {
            return match ($collection) {
                GalleryCollection::Artwork => $this->artworks,
                GalleryCollection::AiPortrait => $this->portraits,
            };
        }

        public function readInterviews(string $directory): ?array
        {
            return $this->interviews;
        }
    };

    $writer = new class($writtenProfiles, $writtenPublications, $writtenGalleries, $writtenInterviews) implements ArchiveContentWriter
    {
        /**
         * @param  list<array{author: AuthorProfile, policy: PrivacyPolicy}>  $writtenProfiles
         * @param  list<list<Publication>>  $writtenPublications
         * @param  array<string, list<GalleryItem>>  $writtenGalleries
         * @param  list<list<Interview>>  $writtenInterviews
         */
        public function __construct(
            public array &$writtenProfiles,
            public array &$writtenPublications,
            public array &$writtenGalleries,
            public array &$writtenInterviews,
        ) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void
        {
            $this->writtenProfiles[] = ['author' => $authorProfile, 'policy' => $privacyPolicy];
        }

        public function upsertPublications(array $publications): void
        {
            $this->writtenPublications[] = $publications;
        }

        public function replaceGalleryCollection(GalleryCollection $collection, array $items): void
        {
            $this->writtenGalleries[$collection->value] = $items;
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
        ->and($report->publicationsSynced)->toBe(2)
        ->and($report->artworksSynced)->toBe(1)
        ->and($report->aiPortraitsSynced)->toBe(1)
        ->and($report->interviewsSynced)->toBe(2)
        ->and($report->sourceDirectory)->toBe('/archive/content')
        ->and($readDirectories)->toBe(['/archive/content'])
        ->and($writtenProfiles)->toHaveCount(1)
        ->and($writtenProfiles[0]['author']->fullName)->toBe('د. عبد الكريم عبد الله الشويطر')
        ->and($writtenProfiles[0]['policy']->title)->toBe('سياسة الخصوصية')
        ->and($writtenPublications)->toHaveCount(1)
        ->and($writtenPublications[0])->toHaveCount(2)
        ->and($writtenGalleries['artwork'])->toHaveCount(1)
        ->and($writtenGalleries['ai_portrait'])->toHaveCount(1)
        ->and($writtenInterviews)->toHaveCount(1)
        ->and($writtenInterviews[0])->toHaveCount(2)
        ->and($invalidations)->toBe(1);
});

it('accepts an explicit directory override and skips optional collections when source files are absent', function (): void {
    $bundle = makeSampleProfileBundle();
    $readDirectories = [];
    $publicationWrites = 0;
    $galleryWrites = 0;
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

        public function readPublications(string $directory): ?array
        {
            return null;
        }

        public function readGalleryItems(string $directory, GalleryCollection $collection): ?array
        {
            return null;
        }

        public function readInterviews(string $directory): ?array
        {
            return null;
        }
    };

    $writer = new class($publicationWrites, $galleryWrites, $interviewWrites) implements ArchiveContentWriter
    {
        public function __construct(
            public int &$publicationWrites,
            public int &$galleryWrites,
            public int &$interviewWrites,
        ) {}

        public function upsertProfileContent(AuthorProfile $authorProfile, PrivacyPolicy $privacyPolicy): void {}

        public function upsertPublications(array $publications): void
        {
            $this->publicationWrites++;
        }

        public function replaceGalleryCollection(GalleryCollection $collection, array $items): void
        {
            $this->galleryWrites++;
        }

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
        ->and($report->publicationsSynced)->toBe(0)
        ->and($report->artworksSynced)->toBe(0)
        ->and($report->aiPortraitsSynced)->toBe(0)
        ->and($report->interviewsSynced)->toBe(0)
        ->and($readDirectories)->toBe(['/custom/content'])
        ->and($publicationWrites)->toBe(0)
        ->and($galleryWrites)->toBe(0)
        ->and($interviewWrites)->toBe(0);
});

it('does not write or invalidate cache when reading publications content fails', function (): void {
    $writes = 0;
    $invalidations = 0;

    $reader = new class implements ContentSourceReader
    {
        public function readProfileContent(string $directory): ProfileContentBundle
        {
            return makeSampleProfileBundle();
        }

        public function readPublications(string $directory): ?array
        {
            throw new ContentSourceException('Invalid publications.yaml');
        }

        public function readGalleryItems(string $directory, GalleryCollection $collection): ?array
        {
            return null;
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

        public function upsertPublications(array $publications): void
        {
            $this->writes++;
        }

        public function replaceGalleryCollection(GalleryCollection $collection, array $items): void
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

    expect(fn () => $sync->sync())->toThrow(ContentSourceException::class, 'Invalid publications.yaml');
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

        public function readPublications(string $directory): ?array
        {
            return null;
        }

        public function readGalleryItems(string $directory, GalleryCollection $collection): ?array
        {
            return null;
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

        public function upsertPublications(array $publications): void
        {
            $this->writes++;
        }

        public function replaceGalleryCollection(GalleryCollection $collection, array $items): void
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

it('exposes clean presentation helpers on PublicationView DTO', function (): void {
    $view = new PublicationView(
        slug: 'hiwariyah-shiriyah',
        type: PublicationType::Diwan,
        title: 'حوارية شعرية',
        coverPath: '/media/publications/hiwariyah-shiriyah-cover.jpg',
        coverWebpPath: '/media/publications/hiwariyah-shiriyah-cover.webp',
        coverWidth: 560,
        coverHeight: 420,
        isLandscapeCover: true,
        pdfPath: '/media/publications/hiwariyah-shiriyah.pdf',
        pdfSizeBytes: 503486,
        legacyPdfPath: '2025/02/d8add988d8a7d8b1d98ad8a9_d8b4d8b9d8b1d98ad8a9.pdf',
        sortOrder: 5,
    );

    expect($view->readerPath())->toBe('/publications/hiwariyah-shiriyah/read')
        ->and($view->downloadPath())->toBe('/publications/hiwariyah-shiriyah/download')
        ->and($view->downloadFilename())->toBe('حوارية شعرية.pdf')
        ->and($view->coverFallbackMimeType())->toBe('image/jpeg');
});
