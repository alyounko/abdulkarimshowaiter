<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Query;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Src\Archive\Application\ArchiveSearch;
use Src\Archive\Application\SearchResultView;
use Src\Archive\Domain\Search\ArabicSearchQuery;
use Src\Archive\Domain\Search\SearchExcerptBuilder;
use Src\Archive\Domain\Text\ArabicTextNormalizer;
use Src\Archive\Infrastructure\Persistence\Model\ArticleRecord;
use Src\Archive\Infrastructure\Persistence\Model\EditorialEssayRecord;
use Src\Archive\Infrastructure\Persistence\Model\InterviewRecord;
use Src\Archive\Infrastructure\Persistence\Model\PoetryLetterRecord;
use Src\Archive\Infrastructure\Persistence\Model\PublicationRecord;

/**
 * Portable Arabic archive search across SQLite (local/tests) and MariaDB 10.6 (InfinityFree).
 *
 * Queries only published Archive works (Articles, Editorial Essays, Poetry Letters,
 * Publications, and Interviews) — never attachments, drafts, or gallery items.
 * Uses pre-computed normalized_search_text with explicit ESCAPE clauses so 2-character
 * Arabic terms (e.g., إب, أم) and diacritic/hamza variants behave identically on both engines.
 */
final readonly class EloquentArchiveSearch implements ArchiveSearch
{
    private const KIND_PRIORITY_ARTICLE = 0;

    private const KIND_PRIORITY_ESSAY = 1;

    private const KIND_PRIORITY_BOOK = 2;

    private const KIND_PRIORITY_DIWAN = 3;

    private const KIND_PRIORITY_INTERVIEW = 4;

    private const KIND_PRIORITY_POETRY_LETTER = 5;

    /**
     * @return literal-string
     */
    public static function likeEscapeClause(string $driver): string
    {
        return $driver === 'sqlite' ? "ESCAPE '\\'" : "ESCAPE '\\\\'";
    }

    /**
     * @return list<SearchResultView>
     */
    public function search(ArabicSearchQuery $query, int $limit = 15): array
    {
        if (! $query->isSearchable() || $limit <= 0) {
            return [];
        }

        $patterns = $query->likePatterns();
        if ($patterns === []) {
            return [];
        }

        /** @var list<array{tier: int, kindPriority: int, publishedTimestamp: int, sortOrder: int, tieBreaker: string, title: string, url: string, excerptSource: string, kind: string}> $candidates */
        $candidates = [];

        $this->collectArticles($query, $patterns, $candidates);
        $this->collectEditorialEssays($query, $patterns, $candidates);
        $this->collectPoetryLetters($query, $patterns, $candidates);
        $this->collectPublications($query, $candidates);
        $this->collectInterviews($query, $candidates);

        usort($candidates, static function (array $a, array $b): int {
            return ($a['tier'] <=> $b['tier'])
                ?: ($a['kindPriority'] <=> $b['kindPriority'])
                ?: ($b['publishedTimestamp'] <=> $a['publishedTimestamp'])
                ?: ($a['sortOrder'] <=> $b['sortOrder'])
                ?: strcmp($a['tieBreaker'], $b['tieBreaker']);
        });

        $top = array_slice($candidates, 0, $limit);

        return array_map(
            static fn (array $candidate): SearchResultView => new SearchResultView(
                title: $candidate['title'],
                url: $candidate['url'],
                excerpt: SearchExcerptBuilder::aroundQuery($candidate['excerptSource'], $query),
                kind: $candidate['kind'],
            ),
            $top,
        );
    }

    /**
     * @param  list<string>  $patterns
     * @param  list<array{tier: int, kindPriority: int, publishedTimestamp: int, sortOrder: int, tieBreaker: string, title: string, url: string, excerptSource: string, kind: string}>  $candidates
     */
    private function collectArticles(ArabicSearchQuery $query, array $patterns, array &$candidates): void
    {
        $builder = ArticleRecord::query()->select([
            'slug',
            'title',
            'plain_text',
            'excerpt',
            'sort_order',
            'published_at',
        ]);

        $this->applyNormalizedTokenFilters($builder, $patterns);

        foreach ($builder->get() as $record) {
            $excerptSource = trim($record->plain_text) !== '' ? $record->plain_text : $record->excerpt;
            $candidates[] = [
                'tier' => $query->titleMatchTier($record->title),
                'kindPriority' => self::KIND_PRIORITY_ARTICLE,
                'publishedTimestamp' => $record->published_at !== null ? (int) $record->published_at->getTimestamp() : 0,
                'sortOrder' => $record->sort_order,
                'tieBreaker' => $record->slug,
                'title' => $record->title,
                'url' => '/articles/'.$record->slug,
                'excerptSource' => $excerptSource,
                'kind' => 'article',
            ];
        }
    }

    /**
     * @param  list<string>  $patterns
     * @param  list<array{tier: int, kindPriority: int, publishedTimestamp: int, sortOrder: int, tieBreaker: string, title: string, url: string, excerptSource: string, kind: string}>  $candidates
     */
    private function collectEditorialEssays(ArabicSearchQuery $query, array $patterns, array &$candidates): void
    {
        $builder = EditorialEssayRecord::query()->select([
            'slug',
            'title',
            'plain_text',
            'excerpt',
            'published_at',
        ]);

        $this->applyNormalizedTokenFilters($builder, $patterns);

        foreach ($builder->get() as $record) {
            $excerptSource = trim($record->plain_text) !== '' ? $record->plain_text : $record->excerpt;
            $candidates[] = [
                'tier' => $query->titleMatchTier($record->title),
                'kindPriority' => self::KIND_PRIORITY_ESSAY,
                'publishedTimestamp' => $record->published_at !== null ? (int) $record->published_at->getTimestamp() : 0,
                'sortOrder' => 0,
                'tieBreaker' => $record->slug,
                'title' => $record->title,
                'url' => '/essays/'.$record->slug,
                'excerptSource' => $excerptSource,
                'kind' => 'essay',
            ];
        }
    }

    /**
     * @param  list<string>  $patterns
     * @param  list<array{tier: int, kindPriority: int, publishedTimestamp: int, sortOrder: int, tieBreaker: string, title: string, url: string, excerptSource: string, kind: string}>  $candidates
     */
    private function collectPoetryLetters(ArabicSearchQuery $query, array $patterns, array &$candidates): void
    {
        $builder = PoetryLetterRecord::query()->select([
            'slug',
            'title',
            'plain_text',
            'sort_order',
        ]);

        $this->applyNormalizedTokenFilters($builder, $patterns);

        foreach ($builder->get() as $record) {
            $candidates[] = [
                'tier' => $query->titleMatchTier($record->title),
                'kindPriority' => self::KIND_PRIORITY_POETRY_LETTER,
                'publishedTimestamp' => 0,
                'sortOrder' => $record->sort_order,
                'tieBreaker' => $record->slug,
                'title' => $record->title,
                'url' => '/poems/'.$record->slug,
                'excerptSource' => $record->plain_text,
                'kind' => 'poetry_letter',
            ];
        }
    }

    /**
     * @param  list<array{tier: int, kindPriority: int, publishedTimestamp: int, sortOrder: int, tieBreaker: string, title: string, url: string, excerptSource: string, kind: string}>  $candidates
     */
    private function collectPublications(ArabicSearchQuery $query, array &$candidates): void
    {
        $records = PublicationRecord::query()
            ->select(['slug', 'type', 'title', 'sort_order'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($records as $record) {
            $normalizedTitle = ArabicTextNormalizer::normalize($record->title);
            if (! $query->matchesNormalizedText($normalizedTitle)) {
                continue;
            }

            $isDiwan = $record->type === 'diwan';
            $candidates[] = [
                'tier' => $query->titleMatchTier($record->title),
                'kindPriority' => $isDiwan ? self::KIND_PRIORITY_DIWAN : self::KIND_PRIORITY_BOOK,
                'publishedTimestamp' => 0,
                'sortOrder' => $record->sort_order,
                'tieBreaker' => $record->slug,
                'title' => $record->title,
                'url' => '/publications/'.$record->slug.'/read',
                'excerptSource' => $isDiwan
                    ? 'ديوان شعر للدكتور عبد الكريم الشويطر'
                    : 'كتاب من مؤلفات الدكتور عبد الكريم الشويطر',
                'kind' => $isDiwan ? 'diwan' : 'book',
            ];
        }
    }

    /**
     * @param  list<array{tier: int, kindPriority: int, publishedTimestamp: int, sortOrder: int, tieBreaker: string, title: string, url: string, excerptSource: string, kind: string}>  $candidates
     */
    private function collectInterviews(ArabicSearchQuery $query, array &$candidates): void
    {
        $records = InterviewRecord::query()
            ->select(['youtube_id', 'title', 'description', 'sort_order'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        foreach ($records as $record) {
            $normalizedCombined = ArabicTextNormalizer::normalize($record->title.' '.$record->description);
            if (! $query->matchesNormalizedText($normalizedCombined)) {
                continue;
            }

            $candidates[] = [
                'tier' => $query->titleMatchTier($record->title),
                'kindPriority' => self::KIND_PRIORITY_INTERVIEW,
                'publishedTimestamp' => 0,
                'sortOrder' => $record->sort_order,
                'tieBreaker' => $record->youtube_id,
                'title' => $record->title,
                'url' => '/interviews',
                'excerptSource' => $record->description,
                'kind' => 'interview',
            ];
        }
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $builder
     * @param  list<string>  $patterns
     */
    private function applyNormalizedTokenFilters(Builder $builder, array $patterns): void
    {
        $connection = $builder->getConnection();
        $driver = $connection instanceof Connection ? $connection->getDriverName() : 'sqlite';
        $sql = $driver === 'sqlite'
            ? "normalized_search_text LIKE ? ESCAPE '\\'"
            : "normalized_search_text LIKE ? ESCAPE '\\\\'";

        foreach ($patterns as $pattern) {
            $builder->whereRaw($sql, [$pattern]);
        }
    }
}
