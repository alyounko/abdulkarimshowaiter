<?php

declare(strict_types=1);

namespace Src\Archive\Application\Import;

final readonly class LegacyProseDataset
{
    /**
     * @param  list<LegacyProseRow>  $articles
     * @param  list<LegacyProseRow>  $editorialEssays
     * @param  list<LegacyProseRow>  $poetryLetters
     */
    public function __construct(
        public string $articlesHubHtml,
        public array $articles,
        public array $editorialEssays,
        public array $poetryLetters,
        public LegacyProseRow $privacyPolicy,
    ) {}
}
