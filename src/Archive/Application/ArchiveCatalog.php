<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

interface ArchiveCatalog
{
    public function homePage(): HomePageView;

    public function authorProfile(): ?AuthorProfileView;

    public function privacyPolicy(): ?PrivacyPolicyView;

    /**
     * @return list<PublicationView>
     */
    public function books(): array;

    /**
     * @return list<PublicationView>
     */
    public function diwans(): array;

    public function publicationBySlug(string $slug): ?PublicationView;

    /**
     * @return list<GalleryItemView>
     */
    public function artworks(): array;

    /**
     * @return list<GalleryItemView>
     */
    public function aiPortraits(): array;

    /**
     * @return list<InterviewView>
     */
    public function interviews(): array;

    /**
     * @return list<ArticleSummaryView>
     */
    public function articles(): array;

    public function articleBySlug(string $slug): ?ArticleView;

    public function writingsPage(int $page, int $perPage = 12): WritingsPageView;

    /**
     * @return list<PoetryLetterSummaryView>
     */
    public function poetryLetters(): array;

    public function poetryLetterBySlug(string $slug): ?PoetryLetterView;

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssays(): array;

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssaysForHub(EditorialEssayHub $hub): array;

    public function editorialEssayBySlug(string $slug): ?EditorialEssayView;

    /**
     * @return list<SitemapEntryView>
     */
    public function sitemapEntries(): array;
}
