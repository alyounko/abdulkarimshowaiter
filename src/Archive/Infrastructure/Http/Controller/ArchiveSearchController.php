<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Archive\Application\ArchiveSearch;
use Src\Archive\Application\SearchResultView;
use Src\Archive\Domain\Search\ArabicSearchQuery;

final readonly class ArchiveSearchController
{
    public function __invoke(Request $request, ArchiveSearch $archiveSearch): JsonResponse
    {
        $raw = $request->query('q', '');
        $query = new ArabicSearchQuery(is_string($raw) ? $raw : '');

        $results = array_map(
            static fn (SearchResultView $result): array => $result->toArray(),
            $archiveSearch->search($query),
        );

        return response()->json(
            data: $results,
            status: 200,
            headers: [
                'Content-Type' => 'application/json; charset=UTF-8',
                'Cache-Control' => 'public, max-age=60',
            ],
            options: JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }
}
