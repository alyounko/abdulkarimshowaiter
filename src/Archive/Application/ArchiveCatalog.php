<?php

declare(strict_types=1);

namespace Src\Archive\Application;

interface ArchiveCatalog
{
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
}
