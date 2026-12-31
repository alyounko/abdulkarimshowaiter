<?php

declare(strict_types=1);

namespace Src\Archive\Application\Seo;

use Src\Archive\Application\ArticleView;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\EditorialEssayView;
use Src\Archive\Application\GalleryItemView;
use Src\Archive\Application\HomePageView;
use Src\Archive\Application\InterviewView;
use Src\Archive\Application\PoetryLetterView;
use Src\Archive\Application\PublicationView;
use Src\Archive\Domain\Publication\PublicationType;

final readonly class StructuredDataBuilder
{
    private const SCHEMA_CONTEXT = 'https://schema.org';

    private const DEFAULT_AUTHOR_NAME = 'د. عبد الكريم الشويطر';

    private const DEFAULT_SITE_NAME = 'د. عبد الكريم الشويطر';

    private const DEFAULT_AUTHOR_IMAGE = '/media/archive/author-portrait.png';

    private const DEFAULT_SHARE_IMAGE = '/media/theme/og-share.jpg';

    private const DEFAULT_ALTERNATE_AUTHOR_NAME = 'Dr. Abdulkarim Al-Showaiter';

    private const DEFAULT_JOB_TITLE = 'طبيب وشاعر وفنان تشكيلي';

    private const DEFAULT_SITE_DESCRIPTION = 'الموقع والأرشيف الرسمي للدكتور عبد الكريم الشويطر — طبيب وشاعر وفنان تشكيلي يمني. يضم الكتب والدواوين الشعرية والمقالات واللوحات الفنية والمقابلات المرئية.';

    /**
     * @var list<string>
     */
    private const KNOWS_ABOUT = [
        'الطب',
        'الشعر العربي',
        'الأدب اليمني',
        'الفن التشكيلي',
    ];

    private string $baseUrl;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function homePage(HomePageView $home): array
    {
        $profile = $home->authorProfile;
        $person = [
            '@context' => self::SCHEMA_CONTEXT,
            '@type' => 'Person',
            '@id' => $this->url('/#author'),
            'name' => $profile !== null ? $profile->fullName : self::DEFAULT_AUTHOR_NAME,
            'alternateName' => self::DEFAULT_ALTERNATE_AUTHOR_NAME,
            'jobTitle' => self::DEFAULT_JOB_TITLE,
            'nationality' => 'Yemeni',
            'knowsLanguage' => 'ar',
            'knowsAbout' => self::KNOWS_ABOUT,
            'url' => $this->url('/about'),
            'image' => $this->url($profile !== null ? $profile->portraitFallbackPath : self::DEFAULT_AUTHOR_IMAGE),
        ];

        if ($profile !== null && $profile->heroSubtitle !== '') {
            $person['description'] = $profile->heroSubtitle;
        }

        $website = [
            '@context' => self::SCHEMA_CONTEXT,
            '@type' => 'WebSite',
            '@id' => $this->url('/#website'),
            'name' => self::DEFAULT_SITE_NAME,
            'alternateName' => 'Dr. Abdulkarim Al-Showaiter Archive',
            'description' => self::DEFAULT_SITE_DESCRIPTION,
            'url' => $this->url('/'),
            'image' => $this->url(self::DEFAULT_SHARE_IMAGE),
            'inLanguage' => 'ar',
            'author' => ['@id' => $this->url('/#author')],
            'publisher' => ['@id' => $this->url('/#author')],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => $this->url('/api/search?q={search_term_string}'),
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return [$person, $website];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function authorProfile(AuthorProfileView $profile): array
    {
        return [
            [
                '@context' => self::SCHEMA_CONTEXT,
                '@type' => 'Person',
                '@id' => $this->url('/#author'),
                'name' => $profile->fullName,
                'alternateName' => self::DEFAULT_ALTERNATE_AUTHOR_NAME,
                'jobTitle' => self::DEFAULT_JOB_TITLE,
                'nationality' => 'Yemeni',
                'knowsLanguage' => 'ar',
                'knowsAbout' => self::KNOWS_ABOUT,
                'url' => $this->url('/about'),
                'mainEntityOfPage' => $this->url('/about'),
                'image' => $this->url($profile->portraitFallbackPath),
                'description' => $profile->heroSubtitle,
            ],
        ];
    }

    /**
     * @param  list<PublicationView>  $publications
     * @return list<array<string, mixed>>
     */
    public function publicationCollection(PublicationType $type, array $publications): array
    {
        [$path, $name] = $this->collectionHubMeta($type);

        $elements = [];
        foreach ($publications as $index => $publication) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'item' => $this->bookPayload($publication, includeContext: false),
            ];
        }

        return [
            [
                '@context' => self::SCHEMA_CONTEXT,
                '@type' => 'ItemList',
                'name' => $name,
                'url' => $this->url($path),
                'inLanguage' => 'ar',
                'numberOfItems' => count($publications),
                'itemListElement' => $elements,
            ],
            $this->breadcrumbList([
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'الأعمال الأدبية', 'path' => '/literature'],
                ['name' => $name, 'path' => $path],
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function publicationReader(PublicationView $publication): array
    {
        [$hubPath, $hubName] = $this->collectionHubMeta($publication->type);

        return [
            $this->bookPayload($publication, includeContext: true),
            $this->breadcrumbList([
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'الأعمال الأدبية', 'path' => '/literature'],
                ['name' => $hubName, 'path' => $hubPath],
                ['name' => $publication->title, 'path' => $publication->readerPath()],
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function article(ArticleView $article): array
    {
        $path = '/articles/'.$article->slug;

        return [
            $this->articlePayload(
                headline: $article->title,
                description: $article->excerpt,
                path: $path,
                publishedDate: $article->publishedDate,
            ),
            $this->breadcrumbList([
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'الأعمال الأدبية', 'path' => '/literature'],
                ['name' => 'المقالات', 'path' => '/articles'],
                ['name' => $article->title, 'path' => $path],
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function editorialEssay(EditorialEssayView $essay): array
    {
        $path = $essay->url();

        return [
            $this->articlePayload(
                headline: $essay->title,
                description: $essay->excerpt,
                path: $path,
                publishedDate: $essay->publishedDate,
            ),
            $this->breadcrumbList([
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => $essay->hubLabel(), 'path' => $essay->hubPath()],
                ['name' => $essay->title, 'path' => $path],
            ]),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function literatureHub(): array
    {
        return $this->collectionHub(
            name: 'الأعمال الأدبية',
            description: 'مجموعة أعمال الدكتور عبد الكريم الشويطر الأدبية: المقالات، الدواوين، الكتب، ومختارات من الشعر العربي.',
            path: '/literature',
            breadcrumbs: [
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'الأعمال الأدبية', 'path' => '/literature'],
            ],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function articlesIndex(): array
    {
        return $this->collectionHub(
            name: 'المقالات',
            description: 'مجموعة من المقالات الفكرية والأدبية والوطنية بقلم الدكتور عبد الكريم الشويطر.',
            path: '/articles',
            breadcrumbs: [
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'الأعمال الأدبية', 'path' => '/literature'],
                ['name' => 'المقالات', 'path' => '/articles'],
            ],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function poetryAnthology(): array
    {
        return $this->collectionHub(
            name: 'مختارات من الشعر العربي',
            description: 'مختارات من الشعر العربي كما انتقاها د. عبد الكريم الشويطر، مرتبة أبجدياً حسب الحروف العربية.',
            path: '/poems',
            breadcrumbs: [
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'الأعمال الأدبية', 'path' => '/literature'],
                ['name' => 'مختارات من الشعر العربي', 'path' => '/poems'],
            ],
        );
    }

    /**
     * @param  list<array{name: string, path: string}>  $breadcrumbs
     * @return list<array<string, mixed>>
     */
    private function collectionHub(
        string $name,
        string $description,
        string $path,
        array $breadcrumbs,
    ): array {
        return [
            [
                '@context' => self::SCHEMA_CONTEXT,
                '@type' => 'CollectionPage',
                'name' => $name,
                'description' => $description,
                'inLanguage' => 'ar',
                'url' => $this->url($path),
            ],
            $this->breadcrumbList($breadcrumbs),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function poetryLetter(PoetryLetterView $letter): array
    {
        $path = '/poems/'.$letter->slug;

        return [
            [
                '@context' => self::SCHEMA_CONTEXT,
                '@type' => 'CollectionPage',
                'name' => $letter->title,
                'inLanguage' => 'ar',
                'url' => $this->url($path),
                'isPartOf' => [
                    '@type' => 'CollectionPage',
                    'name' => 'مختارات من الشعر العربي',
                    'url' => $this->url('/poems'),
                ],
            ],
            $this->breadcrumbList([
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'الأعمال الأدبية', 'path' => '/literature'],
                ['name' => 'مختارات من الشعر العربي', 'path' => '/poems'],
                ['name' => $letter->title, 'path' => $path],
            ]),
        ];
    }

    /**
     * @param  list<GalleryItemView>  $items
     * @return list<array<string, mixed>>
     */
    public function imageGallery(string $name, string $description, string $path, array $items): array
    {
        $media = [];
        foreach ($items as $item) {
            $media[] = [
                '@type' => 'ImageObject',
                'name' => $item->label,
                'contentUrl' => $this->url($item->imagePath),
                'encodingFormat' => $item->imageMimeType(),
            ];
        }

        return [
            [
                '@context' => self::SCHEMA_CONTEXT,
                '@type' => 'ImageGallery',
                'name' => $name,
                'description' => $description,
                'inLanguage' => 'ar',
                'url' => $this->url($path),
                'creator' => $this->authorReference(),
                'numberOfItems' => count($items),
                'associatedMedia' => $media,
            ],
            $this->breadcrumbList([
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => $name, 'path' => $path],
            ]),
        ];
    }

    /**
     * @param  list<InterviewView>  $interviews
     * @return list<array<string, mixed>>
     */
    public function interviews(array $interviews): array
    {
        $elements = [];
        foreach ($interviews as $index => $interview) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'item' => [
                    '@type' => 'VideoObject',
                    'name' => $interview->title,
                    'description' => $interview->description,
                    'thumbnailUrl' => $interview->thumbnailUrl(),
                    'embedUrl' => $interview->embedUrl(),
                    'url' => $interview->watchUrl(),
                ],
            ];
        }

        return [
            [
                '@context' => self::SCHEMA_CONTEXT,
                '@type' => 'ItemList',
                'name' => 'المقابلات المرئية',
                'url' => $this->url('/interviews'),
                'inLanguage' => 'ar',
                'numberOfItems' => count($interviews),
                'itemListElement' => $elements,
            ],
            $this->breadcrumbList([
                ['name' => 'الرئيسية', 'path' => '/'],
                ['name' => 'المقابلات المرئية', 'path' => '/interviews'],
            ]),
        ];
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    public static function encode(array $schema): string
    {
        return json_encode(
            $schema,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function bookPayload(PublicationView $publication, bool $includeContext): array
    {
        $payload = $includeContext ? ['@context' => self::SCHEMA_CONTEXT] : [];

        $encoding = [
            '@type' => 'MediaObject',
            'encodingFormat' => 'application/pdf',
            'contentUrl' => $this->url($publication->downloadPath()),
        ];

        $formattedSize = $publication->formattedPdfSize();
        if ($formattedSize !== null) {
            $encoding['contentSize'] = $formattedSize;
        }

        return $payload + [
            '@type' => 'Book',
            'name' => $publication->title,
            'inLanguage' => 'ar',
            'bookFormat' => 'https://schema.org/EBook',
            'image' => $this->url($publication->coverPath),
            'url' => $this->url($publication->readerPath()),
            'author' => $this->authorReference(),
            'encoding' => $encoding,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function articlePayload(
        string $headline,
        string $description,
        string $path,
        ?string $publishedDate,
    ): array {
        $url = $this->url($path);
        $payload = [
            '@context' => self::SCHEMA_CONTEXT,
            '@type' => 'Article',
            'headline' => $headline,
            'description' => $description,
            'inLanguage' => 'ar',
            'url' => $url,
            'mainEntityOfPage' => $url,
            'image' => $this->url(self::DEFAULT_SHARE_IMAGE),
            'author' => $this->authorReference(),
            'publisher' => $this->authorReference(),
        ];

        $isoDate = $this->toIsoDate($publishedDate);
        if ($isoDate !== null) {
            $payload['datePublished'] = $isoDate;
        }

        return $payload;
    }

    /**
     * @param  list<array{name: string, path: string}>  $crumbs
     * @return array<string, mixed>
     */
    private function breadcrumbList(array $crumbs): array
    {
        $elements = [];
        foreach ($crumbs as $index => $crumb) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $this->url($crumb['path']),
            ];
        }

        return [
            '@context' => self::SCHEMA_CONTEXT,
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    /**
     * @return array{string, string}
     */
    private function collectionHubMeta(PublicationType $type): array
    {
        return match ($type) {
            PublicationType::Book => ['/books', 'الكتب'],
            PublicationType::Diwan => ['/diwans', 'الدواوين'],
        };
    }

    /**
     * @return array{
     *     '@type': string,
     *     name: string,
     *     url: string,
     * }
     */
    private function authorReference(): array
    {
        return [
            '@type' => 'Person',
            'name' => self::DEFAULT_AUTHOR_NAME,
            'url' => $this->url('/about'),
        ];
    }

    private function toIsoDate(?string $date): ?string
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        $normalized = str_replace('/', '-', trim($date));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $normalized) === 1) {
            return $normalized;
        }

        return null;
    }

    private function url(string $path): string
    {
        return $this->baseUrl.'/'.ltrim($path, '/');
    }
}
