<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Query;

use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\CareerStatView;
use Src\Archive\Application\GalleryItemView;
use Src\Archive\Application\InterviewView;
use Src\Archive\Application\PoetryLetterSummaryView;
use Src\Archive\Application\PoetryLetterView;
use Src\Archive\Application\PrivacyPolicyView;
use Src\Archive\Application\PublicationView;
use Src\Archive\Domain\Gallery\GalleryCollection;
use Src\Archive\Domain\Publication\PublicationType;
use Src\Archive\Infrastructure\Persistence\Model\AuthorProfileRecord;
use Src\Archive\Infrastructure\Persistence\Model\GalleryItemRecord;
use Src\Archive\Infrastructure\Persistence\Model\InterviewRecord;
use Src\Archive\Infrastructure\Persistence\Model\PoetryLetterRecord;
use Src\Archive\Infrastructure\Persistence\Model\PrivacyPolicyRecord;
use Src\Archive\Infrastructure\Persistence\Model\PublicationRecord;

final readonly class EloquentArchiveCatalog implements ArchiveCatalog
{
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

        if (! $record instanceof PublicationRecord) {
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
}
