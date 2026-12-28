<?php

declare(strict_types=1);

namespace Src\Archive\Application;

final readonly class AuthorProfileView
{
    /**
     * @param  list<string>  $biographyParagraphs
     * @param  list<string>  $curatedQuotes
     * @param  list<CareerStatView>  $careerStats
     */
    public function __construct(
        public string $fullName,
        public string $heroTitle,
        public string $heroSubtitle,
        public string $birthDate,
        public string $socialStatus,
        public array $biographyParagraphs,
        public string $portraitFallbackPath,
        public string $portraitWebpPath,
        public string $portraitAlt,
        public array $curatedQuotes,
        public array $careerStats,
    ) {}
}
