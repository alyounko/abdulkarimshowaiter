<?php

declare(strict_types=1);

namespace Src\Archive\Application;

interface ArchiveCatalog
{
    public function authorProfile(): ?AuthorProfileView;

    public function privacyPolicy(): ?PrivacyPolicyView;

    /**
     * @return list<InterviewView>
     */
    public function interviews(): array;
}
