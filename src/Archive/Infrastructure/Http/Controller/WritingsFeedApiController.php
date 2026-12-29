<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\WritingCardView;

final readonly class WritingsFeedApiController
{
    private const DEFAULT_PER_PAGE = 12;

    private const CACHE_MAX_AGE_SECONDS = 300;

    public function __invoke(Request $request, ArchiveCatalog $catalog): JsonResponse
    {
        $rawPage = $request->query('page', $request->query('page_num', 1));
        $page = is_numeric($rawPage) ? max(1, (int) $rawPage) : 1;

        $writings = $catalog->writingsPage($page, self::DEFAULT_PER_PAGE);

        $payload = [
            'items' => array_map(
                static fn (WritingCardView $item): array => [
                    'title' => $item->title,
                    'slug' => $item->slug,
                    'url' => $item->url,
                    'excerpt' => $item->excerpt,
                    'published_date' => $item->publishedDate,
                    'kind' => $item->kind,
                ],
                $writings->items,
            ),
            'page' => $writings->page,
            'per_page' => $writings->perPage,
            'total' => $writings->total,
            'has_more' => $writings->hasMore,
        ];

        return response()
            ->json($payload, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            ->setPublic()
            ->setMaxAge(self::CACHE_MAX_AGE_SECONDS);
    }
}
