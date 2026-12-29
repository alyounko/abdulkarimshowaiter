<?php

declare(strict_types=1);

namespace Src\Archive\Application;

interface ArchiveCatalog
{
    public function authorProfile(): ?AuthorProfileView;

    public function privacyPolicy(): ?PrivacyPolicyView;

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
}
