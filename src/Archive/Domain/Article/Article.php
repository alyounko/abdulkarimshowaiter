<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Article;

use DateTimeImmutable;
use InvalidArgumentException;
use Src\Archive\Domain\Text\ProseSafetyAssertion;
use Src\Archive\Domain\ValueObject\ArchiveSlug;

final readonly class Article
{
    public string $title;

    public string $bodyHtml;

    public string $plainText;

    public string $excerpt;

    public string $normalizedSearchText;

    public ?string $authorSignature;

    public int $sortOrder;

    /** @var list<string> */
    public array $legacySlugs;

    /**
     * @param  array<int, string>  $legacySlugs
     */
    public function __construct(
        public ArchiveSlug $slug,
        string $title,
        string $bodyHtml,
        string $plainText,
        string $excerpt,
        string $normalizedSearchText,
        ?string $authorSignature,
        int $sortOrder,
        public ?DateTimeImmutable $publishedAt,
        array $legacySlugs = [],
    ) {
        if ($sortOrder < 1) {
            throw new InvalidArgumentException('Article sortOrder must be at least 1.');
        }

        $this->title = ProseSafetyAssertion::requireNonEmpty($title, 'Article title');
        $cleanHtml = ProseSafetyAssertion::requireNonEmpty($bodyHtml, 'Article bodyHtml');
        ProseSafetyAssertion::assertCleanHtml($cleanHtml, 'Article');

        $this->bodyHtml = $cleanHtml;
        $this->plainText = ProseSafetyAssertion::requireNonEmpty($plainText, 'Article plainText');
        $this->excerpt = ProseSafetyAssertion::requireNonEmpty($excerpt, 'Article excerpt');
        $this->normalizedSearchText = ProseSafetyAssertion::requireNonEmpty($normalizedSearchText, 'Article normalizedSearchText');
        $this->authorSignature = $authorSignature !== null && trim($authorSignature) !== '' ? trim($authorSignature) : null;
        $this->sortOrder = $sortOrder;
        $this->legacySlugs = ProseSafetyAssertion::normalizeLegacySlugs($legacySlugs);
    }
}
