<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Poetry;

use InvalidArgumentException;
use Src\Archive\Domain\Text\ProseSafetyAssertion;
use Src\Archive\Domain\ValueObject\ArchiveSlug;

final readonly class PoetryLetter
{
    public string $letterName;

    public string $title;

    public string $bodyHtml;

    public string $plainText;

    public string $normalizedSearchText;

    public int $sortOrder;

    /** @var list<string> */
    public array $legacySlugs;

    /**
     * @param  array<int, string>  $legacySlugs
     */
    public function __construct(
        public ArchiveSlug $slug,
        string $letterName,
        string $title,
        string $bodyHtml,
        string $plainText,
        string $normalizedSearchText,
        int $sortOrder,
        array $legacySlugs = [],
    ) {
        if ($sortOrder < 1 || $sortOrder > 28) {
            throw new InvalidArgumentException('PoetryLetter sortOrder must be between 1 and 28.');
        }

        $this->letterName = ProseSafetyAssertion::requireNonEmpty($letterName, 'PoetryLetter letterName');
        $this->title = ProseSafetyAssertion::requireNonEmpty($title, 'PoetryLetter title');
        $cleanHtml = ProseSafetyAssertion::requireNonEmpty($bodyHtml, 'PoetryLetter bodyHtml');
        ProseSafetyAssertion::assertCleanHtml($cleanHtml, 'PoetryLetter');

        $this->bodyHtml = $cleanHtml;
        $this->plainText = ProseSafetyAssertion::requireNonEmpty($plainText, 'PoetryLetter plainText');
        $this->normalizedSearchText = ProseSafetyAssertion::requireNonEmpty($normalizedSearchText, 'PoetryLetter normalizedSearchText');
        $this->sortOrder = $sortOrder;
        $this->legacySlugs = ProseSafetyAssertion::normalizeLegacySlugs($legacySlugs);
    }
}
