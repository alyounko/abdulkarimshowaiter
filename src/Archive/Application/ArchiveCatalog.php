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
     * @return list<PoetryLetterSummaryView>
     */
    public function poetryLetters(): array;

    public function poetryLetterBySlug(string $slug): ?PoetryLetterView;
}
