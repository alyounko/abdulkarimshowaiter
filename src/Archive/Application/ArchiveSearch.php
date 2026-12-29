<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\Search\ArabicSearchQuery;

interface ArchiveSearch
{
    /**
     * @return list<SearchResultView>
     */
    public function search(ArabicSearchQuery $query, int $limit = 15): array;
}
