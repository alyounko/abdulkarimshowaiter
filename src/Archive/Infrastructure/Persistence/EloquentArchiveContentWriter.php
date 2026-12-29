<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Persistence;

use Illuminate\Support\Facades\DB;
use Src\Archive\Application\ArchiveContentBundle;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Domain\AuthorProfile\CareerStat;
use Src\Archive\Domain\AuthorProfile\CuratedQuote;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Gallery\GalleryItem;
use Src\Archive\Domain\Interview\Interview;
use Src\Archive\Domain\Publication\Publication;
use Src\Archive\Infrastructure\Persistence\Model\ArticleRecord;
use Src\Archive\Infrastructure\Persistence\Model\AuthorProfileRecord;
use Src\Archive\Infrastructure\Persistence\Model\EditorialEssayRecord;
use Src\Archive\Infrastructure\Persistence\Model\GalleryItemRecord;
use Src\Archive\Infrastructure\Persistence\Model\InterviewRecord;
use Src\Archive\Infrastructure\Persistence\Model\PoetryLetterRecord;
use Src\Archive\Infrastructure\Persistence\Model\PrivacyPolicyRecord;
use Src\Archive\Infrastructure\Persistence\Model\PublicationRecord;

final readonly class EloquentArchiveContentWriter implements ArchiveContentWriter
{
    public function upsertArchiveContent(ArchiveContentBundle $bundle): void
    {
        DB::transaction(static function () use ($bundle): void {
            $authorProfile = $bundle->authorProfile;
            $privacyPolicy = $bundle->privacyPolicy;

            AuthorProfileRecord::query()->updateOrCreate(
                ['key' => AuthorProfileRecord::PRIMARY_KEY],
                [
                    'full_name' => $authorProfile->fullName,
                    'hero_title' => $authorProfile->heroTitle,
                    'hero_subtitle' => $authorProfile->heroSubtitle,
                    'birth_date' => $authorProfile->birthDate,
                    'social_status' => $authorProfile->socialStatus,
                    'biography_paragraphs' => $authorProfile->biographyParagraphs,
                    'portrait_fallback_path' => $authorProfile->portrait->fallbackPath,
                    'portrait_webp_path' => $authorProfile->portrait->webpPath,
                    'portrait_alt' => $authorProfile->portrait->alt,
                    'curated_quotes' => array_map(
                        static fn (CuratedQuote $quote): string => $quote->text,
                        $authorProfile->curatedQuotes,
                    ),
                    'career_stats' => array_map(
                        static fn (CareerStat $stat): array => [
                            'label' => $stat->label,
                            'value' => $stat->value,
                            'icon' => $stat->icon,
                        ],
                        $authorProfile->careerStats,
                    ),
                ],
            );

            PrivacyPolicyRecord::query()->updateOrCreate(
                ['key' => PrivacyPolicyRecord::PRIMARY_KEY],
                [
                    'title' => $privacyPolicy->title,
                    'subtitle' => $privacyPolicy->subtitle,
                    'description' => $privacyPolicy->description,
                    'body_html' => $privacyPolicy->bodyHtml,
                    'plain_text' => $privacyPolicy->plainText,
                ],
            );

            if ($bundle->articles !== null) {
                $slugs = [];
                foreach ($bundle->articles as $article) {
                    $slugs[] = $article->slug->value;
                    ArticleRecord::query()->updateOrCreate(
                        ['slug' => $article->slug->value],
                        [
                            'title' => $article->title,
                            'body_html' => $article->bodyHtml,
                            'plain_text' => $article->plainText,
                            'excerpt' => $article->excerpt,
                            'normalized_search_text' => $article->normalizedSearchText,
                            'author_signature' => $article->authorSignature,
                            'sort_order' => $article->sortOrder,
                            'published_at' => $article->publishedAt?->format('Y-m-d H:i:s'),
                            'legacy_slugs' => $article->legacySlugs,
                        ],
                    );
                }

                if ($slugs === []) {
                    ArticleRecord::query()->delete();
                } else {
                    ArticleRecord::query()->whereNotIn('slug', $slugs)->delete();
                }
            }

            if ($bundle->editorialEssays !== null) {
                $slugs = [];
                foreach ($bundle->editorialEssays as $essay) {
                    $slugs[] = $essay->slug->value;
                    EditorialEssayRecord::query()->updateOrCreate(
                        ['slug' => $essay->slug->value],
                        [
                            'title' => $essay->title,
                            'contextual_hub' => $essay->contextualHub->value,
                            'body_html' => $essay->bodyHtml,
                            'plain_text' => $essay->plainText,
                            'excerpt' => $essay->excerpt,
                            'normalized_search_text' => $essay->normalizedSearchText,
                            'published_at' => $essay->publishedAt?->format('Y-m-d H:i:s'),
                            'legacy_slugs' => $essay->legacySlugs,
                        ],
                    );
                }

                if ($slugs === []) {
                    EditorialEssayRecord::query()->delete();
                } else {
                    EditorialEssayRecord::query()->whereNotIn('slug', $slugs)->delete();
                }
            }

            if ($bundle->poetryLetters !== null) {
                $slugs = [];
                foreach ($bundle->poetryLetters as $letter) {
                    $slugs[] = $letter->slug->value;
                    PoetryLetterRecord::query()->updateOrCreate(
                        ['slug' => $letter->slug->value],
                        [
                            'letter_name' => $letter->letterName,
                            'title' => $letter->title,
                            'body_html' => $letter->bodyHtml,
                            'plain_text' => $letter->plainText,
                            'normalized_search_text' => $letter->normalizedSearchText,
                            'sort_order' => $letter->sortOrder,
                            'legacy_slugs' => $letter->legacySlugs,
                        ],
                    );
                }

                if ($slugs === []) {
                    PoetryLetterRecord::query()->delete();
                } else {
                    PoetryLetterRecord::query()->whereNotIn('slug', $slugs)->delete();
                }
            }
        });
    }

    /**
     * @param  list<Publication>  $publications
     */
    public function upsertPublications(array $publications): void
    {
        DB::transaction(static function () use ($publications): void {
            $syncedSlugs = [];

            foreach ($publications as $publication) {
                $syncedSlugs[] = $publication->slug;

                PublicationRecord::query()->updateOrCreate(
                    ['slug' => $publication->slug],
                    [
                        'type' => $publication->type->value,
                        'title' => $publication->title,
                        'cover_path' => $publication->cover->fallbackPath,
                        'cover_webp_path' => $publication->cover->webpPath,
                        'cover_width' => $publication->cover->width,
                        'cover_height' => $publication->cover->height,
                        'is_landscape_cover' => $publication->isLandscapeCover(),
                        'pdf_path' => $publication->pdfPath,
                        'pdf_size_bytes' => $publication->pdfSizeBytes,
                        'legacy_pdf_path' => $publication->legacyPdfPath,
                        'sort_order' => $publication->sortOrder,
                    ],
                );
            }

            if ($syncedSlugs === []) {
                PublicationRecord::query()->delete();

                return;
            }

            PublicationRecord::query()
                ->whereNotIn('slug', $syncedSlugs)
                ->delete();
        });
    }

    /**
     * @param  list<GalleryItem>  $items
     */
    public function replaceGalleryCollection(GalleryCollection $collection, array $items): void
    {
        DB::transaction(static function () use ($collection, $items): void {
            $syncedSlugs = [];

            foreach ($items as $item) {
                $syncedSlugs[] = $item->slug;

                GalleryItemRecord::query()->updateOrCreate(
                    ['slug' => $item->slug],
                    [
                        'collection' => $collection->value,
                        'label' => $item->label,
                        'image_path' => $item->imagePath,
                        'webp_path' => $item->webpPath,
                        'sort_order' => $item->sortOrder,
                    ],
                );
            }

            $pruneQuery = GalleryItemRecord::query()
                ->where('collection', $collection->value);

            if ($syncedSlugs !== []) {
                $pruneQuery->whereNotIn('slug', $syncedSlugs);
            }

            $pruneQuery->delete();
        });
    }

    /**
     * @param  list<Interview>  $interviews
     */
    public function syncInterviews(array $interviews): void
    {
        DB::transaction(static function () use ($interviews): void {
            $youtubeIds = [];

            foreach ($interviews as $interview) {
                $youtubeIds[] = $interview->youtubeId->value;

                InterviewRecord::query()->updateOrCreate(
                    ['youtube_id' => $interview->youtubeId->value],
                    [
                        'title' => $interview->title,
                        'description' => $interview->description,
                        'start_seconds' => $interview->startSeconds,
                        'sort_order' => $interview->sortOrder,
                    ],
                );
            }

            if ($youtubeIds === []) {
                InterviewRecord::query()->delete();
            } else {
                InterviewRecord::query()
                    ->whereNotIn('youtube_id', $youtubeIds)
                    ->delete();
            }
        });
    }
}
