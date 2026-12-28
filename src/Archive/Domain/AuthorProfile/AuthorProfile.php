<?php

declare(strict_types=1);

namespace Src\Archive\Domain\AuthorProfile;

use InvalidArgumentException;

final readonly class AuthorProfile
{
    public string $fullName;

    public string $heroTitle;

    public string $heroSubtitle;

    public string $birthDate;

    public string $socialStatus;

    /** @var list<string> */
    public array $biographyParagraphs;

    public PortraitImage $portrait;

    /** @var list<CuratedQuote> */
    public array $curatedQuotes;

    /** @var list<CareerStat> */
    public array $careerStats;

    /**
     * @param  list<string>  $biographyParagraphs
     * @param  list<CuratedQuote>  $curatedQuotes
     * @param  list<CareerStat>  $careerStats
     */
    public function __construct(
        string $fullName,
        string $heroTitle,
        string $heroSubtitle,
        string $birthDate,
        string $socialStatus,
        array $biographyParagraphs,
        PortraitImage $portrait,
        array $curatedQuotes,
        array $careerStats,
    ) {
        $this->fullName = self::requireNonEmpty($fullName, 'Author full name');
        $this->heroTitle = self::requireNonEmpty($heroTitle, 'Author hero title');
        $this->heroSubtitle = self::requireNonEmpty($heroSubtitle, 'Author hero subtitle');
        $this->birthDate = self::requireNonEmpty($birthDate, 'Author birth date');
        $this->socialStatus = self::requireNonEmpty($socialStatus, 'Author social status');

        if ($biographyParagraphs === []) {
            throw new InvalidArgumentException('AuthorProfile requires at least one biography paragraph.');
        }

        $normalizedParagraphs = [];
        foreach ($biographyParagraphs as $paragraph) {
            $normalizedParagraphs[] = self::requireNonEmpty($paragraph, 'Biography paragraph');
        }

        if ($curatedQuotes === []) {
            throw new InvalidArgumentException('AuthorProfile requires at least one curated quote.');
        }

        if ($careerStats === []) {
            throw new InvalidArgumentException('AuthorProfile requires at least one career stat.');
        }

        $this->biographyParagraphs = $normalizedParagraphs;
        $this->portrait = $portrait;
        $this->curatedQuotes = $curatedQuotes;
        $this->careerStats = $careerStats;
    }

    private static function requireNonEmpty(string $value, string $field): string
    {
        $trimmed = trim($value);

        if ($trimmed === '') {
            throw new InvalidArgumentException(sprintf('%s must not be empty.', $field));
        }

        return $trimmed;
    }
}
