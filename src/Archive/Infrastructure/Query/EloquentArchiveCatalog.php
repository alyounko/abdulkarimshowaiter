<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Query;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Src\Archive\Application\ArchiveCatalog;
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
use Src\Archive\Application\SitemapEntryView;
use Src\Archive\Application\WritingCardView;
use Src\Archive\Application\WritingsPageView;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Publication\PublicationType;
use Src\Archive\Infrastructure\Persistence\Model\ArticleRecord;
use Src\Archive\Infrastructure\Persistence\Model\AuthorProfileRecord;
use Src\Archive\Infrastructure\Persistence\Model\EditorialEssayRecord;
use Src\Archive\Infrastructure\Persistence\Model\GalleryItemRecord;
use Src\Archive\Infrastructure\Persistence\Model\InterviewRecord;
use Src\Archive\Infrastructure\Persistence\Model\PoetryLetterRecord;
use Src\Archive\Infrastructure\Persistence\Model\PrivacyPolicyRecord;
use Src\Archive\Infrastructure\Persistence\Model\PublicationRecord;

final readonly class EloquentArchiveCatalog implements ArchiveCatalog
{
    public function homePage(): HomePageView
    {
        $authorProfile = $this->authorProfile();
        $artworksCount = GalleryItemRecord::query()
            ->where('collection', GalleryCollection::Artwork->value)
            ->count();
        $writingsCount = ArticleRecord::query()->count() + EditorialEssayRecord::query()->count();

        $careerStats = $authorProfile !== null
            ? $this->resolveHomeCareerStats($authorProfile->careerStats, $artworksCount)
            : [];

        return new HomePageView(
            authorProfile: $authorProfile,
            artworksCount: $artworksCount,
            writingsCount: $writingsCount,
            careerStats: $careerStats,
            hubCards: $this->defaultHomeHubCards(),
        );
    }

    public function authorProfile(): ?AuthorProfileView
    {
        $record = AuthorProfileRecord::query()
            ->where('key', AuthorProfileRecord::PRIMARY_KEY)
            ->first();

        if (! $record instanceof AuthorProfileRecord) {
            return null;
        }

        $stats = array_values(array_map(
            static fn (array $stat): CareerStatView => new CareerStatView(
                label: (string) $stat['label'],
                value: (int) $stat['value'],
                icon: (string) $stat['icon'],
            ),
            $record->career_stats,
        ));

        return new AuthorProfileView(
            fullName: $record->full_name,
            heroTitle: $record->hero_title,
            heroSubtitle: $record->hero_subtitle,
            birthDate: $record->birth_date,
            socialStatus: $record->social_status,
            biographyParagraphs: array_values($record->biography_paragraphs),
            portraitFallbackPath: $record->portrait_fallback_path,
            portraitWebpPath: $record->portrait_webp_path,
            portraitAlt: $record->portrait_alt,
            curatedQuotes: array_values($record->curated_quotes),
            careerStats: $stats,
        );
    }

    public function privacyPolicy(): ?PrivacyPolicyView
    {
        $record = PrivacyPolicyRecord::query()
            ->where('key', PrivacyPolicyRecord::PRIMARY_KEY)
            ->first();

        if (! $record instanceof PrivacyPolicyRecord) {
            return null;
        }

        return new PrivacyPolicyView(
            title: $record->title,
            subtitle: $record->subtitle,
            description: $record->description,
            bodyHtml: $record->body_html,
            plainText: $record->plain_text,
        );
    }

    public function books(): array
    {
        return $this->publicationsByType(PublicationType::Book);
    }

    public function diwans(): array
    {
        return $this->publicationsByType(PublicationType::Diwan);
    }

    public function publicationBySlug(string $slug): ?PublicationView
    {
        $record = PublicationRecord::query()
            ->where('slug', $slug)
            ->first();

        if (! $record instanceof PublicationRecord || $record->slug !== $slug) {
            return null;
        }

        return $this->toPublicationView($record);
    }

    /**
     * @return list<GalleryItemView>
     */
    public function artworks(): array
    {
        return $this->galleryItems(GalleryCollection::Artwork);
    }

    /**
     * @return list<GalleryItemView>
     */
    public function aiPortraits(): array
    {
        return $this->galleryItems(GalleryCollection::AiPortrait);
    }

    /**
     * @return list<InterviewView>
     */
    public function interviews(): array
    {
        $records = InterviewRecord::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $views = [];

        foreach ($records as $record) {
            $views[] = new InterviewView(
                youtubeId: $record->youtube_id,
                title: $record->title,
                description: $record->description,
                startSeconds: $record->start_seconds,
                sortOrder: $record->sort_order,
            );
        }

        return $views;
    }

    /**
     * @return list<ArticleSummaryView>
     */
    public function articles(): array
    {
        $records = ArticleRecord::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $views = [];

        foreach ($records as $record) {
            $views[] = new ArticleSummaryView(
                slug: $record->slug,
                title: $record->title,
                excerpt: $record->excerpt,
                sortOrder: $record->sort_order,
                publishedDate: $record->published_at?->format('Y/m/d'),
                url: '/articles/'.$record->slug,
            );
        }

        return $views;
    }

    public function articleBySlug(string $slug): ?ArticleView
    {
        $record = ArticleRecord::query()
            ->where('slug', $slug)
            ->first();

        if (! $record instanceof ArticleRecord || $record->slug !== $slug) {
            return null;
        }

        return new ArticleView(
            slug: $record->slug,
            title: $record->title,
            bodyHtml: $record->body_html,
            excerpt: $record->excerpt,
            authorSignature: $record->author_signature,
            publishedDate: $record->published_at?->format('Y/m/d'),
            sortOrder: $record->sort_order,
        );
    }

    public function writingsPage(int $page, int $perPage = 12): WritingsPageView
    {
        $normalizedPage = max(1, $page);
        $normalizedPerPage = max(1, $perPage);
        $offset = ($normalizedPage - 1) * $normalizedPerPage;

        $articlesQuery = DB::table('archive_articles')->select([
            'id',
            'slug',
            'title',
            'excerpt',
            'published_at',
            'sort_order',
            DB::raw("'article' as kind"),
        ]);

        $essaysQuery = DB::table('archive_editorial_essays')->select([
            'id',
            'slug',
            'title',
            'excerpt',
            'published_at',
            DB::raw('0 as sort_order'),
            DB::raw("'editorial_essay' as kind"),
        ]);

        $unionQuery = $articlesQuery->unionAll($essaysQuery);

        $total = DB::query()->fromSub($unionQuery, 'writings')->count();

        $rows = DB::query()
            ->fromSub($unionQuery, 'writings')
            ->orderByRaw('CASE WHEN published_at IS NULL THEN 1 ELSE 0 END ASC')
            ->orderByDesc('published_at')
            ->orderBy('sort_order')
            ->orderBy('kind')
            ->orderBy('id')
            ->offset($offset)
            ->limit($normalizedPerPage)
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $slug = (string) $row->slug;
            $kind = $row->kind === 'editorial_essay' ? 'editorial_essay' : 'article';
            $publishedAtRaw = $row->published_at;
            $publishedDate = is_string($publishedAtRaw) && $publishedAtRaw !== ''
                ? Carbon::parse($publishedAtRaw)->format('Y/m/d')
                : null;

            $items[] = new WritingCardView(
                slug: $slug,
                title: (string) $row->title,
                excerpt: (string) $row->excerpt,
                publishedDate: $publishedDate,
                url: $kind === 'editorial_essay' ? '/essays/'.$slug : '/articles/'.$slug,
                kind: $kind,
            );
        }

        return new WritingsPageView(
            items: $items,
            page: $normalizedPage,
            perPage: $normalizedPerPage,
            total: $total,
            hasMore: ($offset + count($items)) < $total,
        );
    }

    /**
     * @return list<PoetryLetterSummaryView>
     */
    public function poetryLetters(): array
    {
        $records = PoetryLetterRecord::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $views = [];

        foreach ($records as $record) {
            $views[] = new PoetryLetterSummaryView(
                slug: $record->slug,
                letterName: $record->letter_name,
                title: $record->title,
                sortOrder: $record->sort_order,
                url: '/poems/'.$record->slug,
            );
        }

        return $views;
    }

    public function poetryLetterBySlug(string $slug): ?PoetryLetterView
    {
        $record = PoetryLetterRecord::query()
            ->where('slug', $slug)
            ->first();

        if (! $record instanceof PoetryLetterRecord || $record->slug !== $slug) {
            return null;
        }

        return new PoetryLetterView(
            slug: $record->slug,
            letterName: $record->letter_name,
            title: $record->title,
            bodyHtml: $record->body_html,
            sortOrder: $record->sort_order,
        );
    }

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssays(): array
    {
        $records = EditorialEssayRecord::query()
            ->orderBy('published_at')
            ->orderBy('id')
            ->get();

        $views = [];

        foreach ($records as $record) {
            $views[] = $this->toEditorialEssaySummaryView($record);
        }

        return $views;
    }

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssaysForHub(EditorialEssayHub $hub): array
    {
        $records = EditorialEssayRecord::query()
            ->where('contextual_hub', $hub->value)
            ->orderBy('published_at')
            ->orderBy('id')
            ->get();

        $views = [];

        foreach ($records as $record) {
            $views[] = $this->toEditorialEssaySummaryView($record);
        }

        return $views;
    }

    public function editorialEssayBySlug(string $slug): ?EditorialEssayView
    {
        $record = EditorialEssayRecord::query()
            ->where('slug', $slug)
            ->first();

        if (! $record instanceof EditorialEssayRecord || $record->slug !== $slug) {
            return null;
        }

        return new EditorialEssayView(
            slug: $record->slug,
            title: $record->title,
            bodyHtml: $record->body_html,
            excerpt: $record->excerpt,
            contextualHub: EditorialEssayHub::from($record->contextual_hub),
            publishedDate: $record->published_at?->format('Y/m/d'),
        );
    }

    /**
     * @return list<SitemapEntryView>
     */
    public function sitemapEntries(): array
    {
        $galleryImages = GalleryItemRecord::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['collection', 'image_path'])
            ->groupBy('collection')
            ->map(static fn ($items): array => array_values(array_filter(
                $items->pluck('image_path')->all(),
                static fn (mixed $path): bool => is_string($path) && $path !== '',
            )));

        $entries = $this->coreHubSitemapEntries([
            '/' => ['/media/theme/og-share.jpg'],
            '/artworks' => $galleryImages->get(GalleryCollection::Artwork->value, []),
            '/ai-portraits' => $galleryImages->get(GalleryCollection::AiPortrait->value, []),
        ]);

        $publications = PublicationRecord::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['slug', 'cover_path']);

        foreach ($publications as $publication) {
            $coverImages = is_string($publication->cover_path) && $publication->cover_path !== ''
                ? [$publication->cover_path]
                : [];

            $entries[] = new SitemapEntryView(
                path: '/publications/'.$publication->slug.'/read',
                lastModified: null,
                changeFreq: 'monthly',
                priority: '0.8',
                images: $coverImages,
            );
        }

        $articles = ArticleRecord::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['slug', 'published_at']);

        foreach ($articles as $article) {
            $entries[] = new SitemapEntryView(
                path: '/articles/'.$article->slug,
                lastModified: $article->published_at?->format('Y-m-d'),
                changeFreq: 'monthly',
                priority: '0.7',
            );
        }

        $essays = EditorialEssayRecord::query()
            ->orderBy('published_at')
            ->orderBy('id')
            ->get(['slug', 'published_at']);

        foreach ($essays as $essay) {
            $entries[] = new SitemapEntryView(
                path: '/essays/'.$essay->slug,
                lastModified: $essay->published_at?->format('Y-m-d'),
                changeFreq: 'monthly',
                priority: '0.7',
            );
        }

        $letters = PoetryLetterRecord::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['slug']);

        foreach ($letters as $letter) {
            $entries[] = new SitemapEntryView(
                path: '/poems/'.$letter->slug,
                lastModified: null,
                changeFreq: 'monthly',
                priority: '0.7',
            );
        }

        return $entries;
    }

    /**
     * @param  array<string, list<string>>  $hubImages
     * @return list<SitemapEntryView>
     */
    private function coreHubSitemapEntries(array $hubImages = []): array
    {
        $hubs = [
            ['/', 'weekly', '1.0'],
            ['/about', 'monthly', '0.8'],
            ['/literature', 'weekly', '0.9'],
            ['/books', 'monthly', '0.9'],
            ['/diwans', 'monthly', '0.9'],
            ['/articles', 'weekly', '0.9'],
            ['/poems', 'monthly', '0.9'],
            ['/artworks', 'monthly', '0.8'],
            ['/ai-portraits', 'monthly', '0.8'],
            ['/interviews', 'monthly', '0.8'],
            ['/contact', 'yearly', '0.6'],
            ['/privacy', 'yearly', '0.4'],
        ];

        return array_map(
            static fn (array $hub): SitemapEntryView => new SitemapEntryView(
                path: $hub[0],
                lastModified: null,
                changeFreq: $hub[1],
                priority: $hub[2],
                images: $hubImages[$hub[0]] ?? [],
            ),
            $hubs,
        );
    }

    private function toEditorialEssaySummaryView(EditorialEssayRecord $record): EditorialEssaySummaryView
    {
        return new EditorialEssaySummaryView(
            slug: $record->slug,
            title: $record->title,
            excerpt: $record->excerpt,
            contextualHub: EditorialEssayHub::from($record->contextual_hub),
            publishedDate: $record->published_at?->format('Y/m/d'),
            url: '/essays/'.$record->slug,
        );
    }

    /**
     * @return list<PublicationView>
     */
    private function publicationsByType(PublicationType $type): array
    {
        $records = PublicationRecord::query()
            ->where('type', $type->value)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $views = [];
        foreach ($records as $record) {
            $views[] = $this->toPublicationView($record);
        }

        return $views;
    }

    private function toPublicationView(PublicationRecord $record): PublicationView
    {
        return new PublicationView(
            slug: $record->slug,
            type: PublicationType::from($record->type),
            title: $record->title,
            coverPath: $record->cover_path,
            coverWebpPath: $record->cover_webp_path,
            coverWidth: $record->cover_width,
            coverHeight: $record->cover_height,
            isLandscapeCover: $record->is_landscape_cover,
            pdfPath: $record->pdf_path,
            pdfSizeBytes: $record->pdf_size_bytes,
            legacyPdfPath: $record->legacy_pdf_path,
            sortOrder: $record->sort_order,
        );
    }

    /**
     * @return list<GalleryItemView>
     */
    private function galleryItems(GalleryCollection $collection): array
    {
        return array_values(
            GalleryItemRecord::query()
                ->where('collection', $collection->value)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(static fn (GalleryItemRecord $record): GalleryItemView => new GalleryItemView(
                    slug: $record->slug,
                    label: $record->label,
                    imagePath: $record->image_path,
                    webpPath: $record->webp_path,
                    sortOrder: $record->sort_order,
                ))
                ->all(),
        );
    }

    /**
     * @param  list<CareerStatView>  $profileStats
     * @return list<CareerStatView>
     */
    private function resolveHomeCareerStats(array $profileStats, int $liveArtworksCount): array
    {
        return array_map(
            static function (CareerStatView $stat) use ($liveArtworksCount): CareerStatView {
                if ($stat->icon === 'fas fa-palette' || $stat->label === 'لوحة فنية') {
                    return new CareerStatView(
                        label: $stat->label,
                        value: $liveArtworksCount,
                        icon: $stat->icon,
                    );
                }

                return $stat;
            },
            $profileStats,
        );
    }

    /**
     * @return list<HomeHubCardView>
     */
    private function defaultHomeHubCards(): array
    {
        return [
            new HomeHubCardView(
                title: 'الأدب',
                description: 'تصفح المجموعات الشعرية والأعمال الأدبية، حيث تتجلى الكلمة وتزهر المعاني.',
                url: '/literature',
                imageFallbackPath: '/media/publications/mahrajan-al-huruf-cover.png',
                imageWebpPath: '/media/publications/mahrajan-al-huruf-cover.webp',
                imageAlt: 'الأدب',
            ),
            new HomeHubCardView(
                title: 'الفن التشكيلي',
                description: 'لوحات فنية تشكيلية من إبداع الطبيب الشاعر الفنان، تعبر عن جماليات الطبيعة والوجدان.',
                url: '/artworks',
                imageFallbackPath: '/media/artworks/artwork-01.png',
                imageWebpPath: '/media/artworks/artwork-01.webp',
                imageAlt: 'الفن التشكيلي',
            ),
            new HomeHubCardView(
                title: 'تحوُّلات فنية بالذكاء الاصطناعي',
                description: 'بورتريهات مُتقَنة خلّفها لقاء بين فن الدكتور وإمكانيات الذكاء الاصطناعي.',
                url: '/ai-portraits',
                imageFallbackPath: '/media/ai-portraits/portrait-01.png',
                imageWebpPath: '/media/ai-portraits/portrait-01.webp',
                imageAlt: 'تحوُّلات فنية بالذكاء الاصطناعي',
            ),
        ];
    }
}
