<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Query;

use Src\Archive\Application\Port\LegacyRedirectMapReader;
use Src\Archive\Application\Redirect\LegacyRedirectMap;
use Src\Archive\Infrastructure\Persistence\Model\ArticleRecord;
use Src\Archive\Infrastructure\Persistence\Model\EditorialEssayRecord;
use Src\Archive\Infrastructure\Persistence\Model\PoetryLetterRecord;
use Src\Archive\Infrastructure\Persistence\Model\PublicationRecord;

final readonly class EloquentLegacyRedirectMapReader implements LegacyRedirectMapReader
{
    public function read(): LegacyRedirectMap
    {
        $slugTargets = [];

        foreach (ArticleRecord::query()->select(['slug', 'legacy_slugs'])->get() as $article) {
            $target = '/articles/'.$article->slug;
            foreach ($this->stringList($article->legacy_slugs) as $legacySlug) {
                $slugTargets[$legacySlug] = $target;
            }
        }

        foreach (EditorialEssayRecord::query()->select(['slug', 'legacy_slugs'])->get() as $essay) {
            $target = '/essays/'.$essay->slug;
            foreach ($this->stringList($essay->legacy_slugs) as $legacySlug) {
                $slugTargets[$legacySlug] = $target;
            }
        }

        foreach (PoetryLetterRecord::query()->select(['slug', 'legacy_slugs'])->get() as $letter) {
            $target = '/poems/'.$letter->slug;
            foreach ($this->stringList($letter->legacy_slugs) as $legacySlug) {
                $slugTargets[$legacySlug] = $target;
            }
        }

        $publicationPdfSlugs = [];

        foreach (
            PublicationRecord::query()
                ->whereNotNull('legacy_pdf_path')
                ->select(['slug', 'legacy_pdf_path'])
                ->get() as $publication
        ) {
            $legacyPdfPath = $publication->legacy_pdf_path;
            if (is_string($legacyPdfPath) && $legacyPdfPath !== '') {
                $publicationPdfSlugs[$legacyPdfPath] = $publication->slug;
            }
        }

        return LegacyRedirectMap::fromRaw($slugTargets, $publicationPdfSlugs);
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $item) {
            if (is_string($item) && $item !== '') {
                $result[] = $item;
            }
        }

        return $result;
    }
}
