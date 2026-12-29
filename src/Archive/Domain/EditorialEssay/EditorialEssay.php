<?php

declare(strict_types=1);

namespace Src\Archive\Domain\EditorialEssay;

use DateTimeImmutable;
use Src\Archive\Domain\Text\ProseSafetyAssertion;
use Src\Archive\Domain\ValueObject\ArchiveSlug;

final readonly class EditorialEssay
{
    public string $title;

    public string $bodyHtml;

    public string $plainText;

    public string $excerpt;

    public string $normalizedSearchText;

    /** @var list<string> */
    public array $legacySlugs;

    /**
     * @param  array<int, string>  $legacySlugs
     */
    public function __construct(
        public ArchiveSlug $slug,
        string $title,
        public EditorialEssayHub $contextualHub,
        string $bodyHtml,
        string $plainText,
        string $excerpt,
        string $normalizedSearchText,
        public ?DateTimeImmutable $publishedAt,
        array $legacySlugs = [],
    ) {
        $this->title = ProseSafetyAssertion::requireNonEmpty($title, 'EditorialEssay title');
        $cleanHtml = ProseSafetyAssertion::requireNonEmpty($bodyHtml, 'EditorialEssay bodyHtml');
        ProseSafetyAssertion::assertCleanHtml($cleanHtml, 'EditorialEssay');

        $this->bodyHtml = $cleanHtml;
        $this->plainText = ProseSafetyAssertion::requireNonEmpty($plainText, 'EditorialEssay plainText');
        $this->excerpt = ProseSafetyAssertion::requireNonEmpty($excerpt, 'EditorialEssay excerpt');
        $this->normalizedSearchText = ProseSafetyAssertion::requireNonEmpty($normalizedSearchText, 'EditorialEssay normalizedSearchText');
        $this->legacySlugs = ProseSafetyAssertion::normalizeLegacySlugs($legacySlugs);
    }
}
