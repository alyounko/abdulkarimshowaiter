<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Query;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\ArticleSummaryView;
use Src\Archive\Application\ArticleView;
use Src\Archive\Application\AuthorProfileView;
use Src\Archive\Application\EditorialEssaySummaryView;
use Src\Archive\Application\EditorialEssayView;
use Src\Archive\Application\GalleryItemView;
use Src\Archive\Application\HomePageView;
use Src\Archive\Application\InterviewView;
use Src\Archive\Application\PoetryLetterSummaryView;
use Src\Archive\Application\PoetryLetterView;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\PrivacyPolicyView;
use Src\Archive\Application\PublicationView;
use Src\Archive\Application\SitemapEntryView;
use Src\Archive\Application\WritingsPageView;
use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final readonly class CachedArchiveCatalog implements ArchiveCacheInvalidator, ArchiveCatalog
{
    public const VERSION_KEY = 'archive.cache_version';

    // Bump when a cached view DTO changes shape, so a deploy never reads stale serialized objects.
    private const CACHE_SCHEMA = 1;

    private const NOT_FOUND_SENTINEL = '__NOT_FOUND__';

    private const TTL_SECONDS = 3600;

    public function __construct(
        private ArchiveCatalog $inner,
        private CacheRepository $cache,
    ) {}

    public function homePage(): HomePageView
    {
        /** @var HomePageView $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('home_page'),
            self::TTL_SECONDS,
            fn (): HomePageView => $this->inner->homePage(),
        );

        return $cached;
    }

    public function authorProfile(): ?AuthorProfileView
    {
        $cached = $this->cache->remember(
            $this->versionedKey('author_profile'),
            self::TTL_SECONDS,
            fn (): AuthorProfileView|string => $this->inner->authorProfile() ?? self::NOT_FOUND_SENTINEL,
        );

        return $cached instanceof AuthorProfileView ? $cached : null;
    }

    public function privacyPolicy(): ?PrivacyPolicyView
    {
        $cached = $this->cache->remember(
            $this->versionedKey('privacy_policy'),
            self::TTL_SECONDS,
            fn (): PrivacyPolicyView|string => $this->inner->privacyPolicy() ?? self::NOT_FOUND_SENTINEL,
        );

        return $cached instanceof PrivacyPolicyView ? $cached : null;
    }

    public function books(): array
    {
        /** @var list<PublicationView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('publications.books'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->books(),
        );

        return $cached;
    }

    public function diwans(): array
    {
        /** @var list<PublicationView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('publications.diwans'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->diwans(),
        );

        return $cached;
    }

    public function publicationBySlug(string $slug): ?PublicationView
    {
        $key = $this->versionedKey('publications.slug.'.hash('sha256', $slug));
        $cached = $this->cache->get($key);

        if ($cached instanceof PublicationView) {
            return $cached;
        }

        // Do not cache unknown-slug misses to prevent unbounded cache key flooding.
        $publication = $this->inner->publicationBySlug($slug);
        if ($publication !== null) {
            $this->cache->put($key, $publication, self::TTL_SECONDS);
        }

        return $publication;
    }

    /**
     * @return list<GalleryItemView>
     */
    public function artworks(): array
    {
        /** @var list<GalleryItemView> $items */
        $items = $this->cache->remember(
            $this->versionedKey('gallery.artworks'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->artworks(),
        );

        return $items;
    }

    /**
     * @return list<GalleryItemView>
     */
    public function aiPortraits(): array
    {
        /** @var list<GalleryItemView> $items */
        $items = $this->cache->remember(
            $this->versionedKey('gallery.ai_portraits'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->aiPortraits(),
        );

        return $items;
    }

    /**
     * @return list<InterviewView>
     */
    public function interviews(): array
    {
        /** @var list<InterviewView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('interviews'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->interviews(),
        );

        return $cached;
    }

    /**
     * @return list<ArticleSummaryView>
     */
    public function articles(): array
    {
        /** @var list<ArticleSummaryView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('articles.index'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->articles(),
        );

        return $cached;
    }

    public function articleBySlug(string $slug): ?ArticleView
    {
        $key = $this->versionedKey('articles.slug.'.hash('sha256', $slug));
        $cached = $this->cache->get($key);

        if ($cached instanceof ArticleView) {
            return $cached;
        }

        // Do not cache unknown-slug misses to prevent unbounded cache key flooding.
        $article = $this->inner->articleBySlug($slug);
        if ($article !== null) {
            $this->cache->put($key, $article, self::TTL_SECONDS);
        }

        return $article;
    }

    public function writingsPage(int $page, int $perPage = 12): WritingsPageView
    {
        $normalizedPage = max(1, $page);
        $normalizedPerPage = max(1, $perPage);
        $key = $this->versionedKey(sprintf('writings.p%d.n%d', $normalizedPage, $normalizedPerPage));

        $cached = $this->cache->get($key);
        if ($cached instanceof WritingsPageView) {
            return $cached;
        }

        $result = $this->inner->writingsPage($normalizedPage, $normalizedPerPage);
        if ($result->items !== [] || $normalizedPage === 1) {
            $this->cache->put($key, $result, self::TTL_SECONDS);
        }

        return $result;
    }

    /**
     * @return list<PoetryLetterSummaryView>
     */
    public function poetryLetters(): array
    {
        /** @var list<PoetryLetterSummaryView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('poetry_letters'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->poetryLetters(),
        );

        return $cached;
    }

    public function poetryLetterBySlug(string $slug): ?PoetryLetterView
    {
        $key = $this->versionedKey('poetry_letters.slug.'.hash('sha256', $slug));
        $cached = $this->cache->get($key);

        if ($cached instanceof PoetryLetterView) {
            return $cached;
        }

        $letter = $this->inner->poetryLetterBySlug($slug);
        if ($letter !== null) {
            $this->cache->put($key, $letter, self::TTL_SECONDS);
        }

        return $letter;
    }

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssays(): array
    {
        /** @var list<EditorialEssaySummaryView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('editorial_essays.all'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->editorialEssays(),
        );

        return $cached;
    }

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssaysForHub(EditorialEssayHub $hub): array
    {
        /** @var list<EditorialEssaySummaryView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('editorial_essays.hub.'.$hub->value),
            self::TTL_SECONDS,
            fn (): array => $this->inner->editorialEssaysForHub($hub),
        );

        return $cached;
    }

    public function editorialEssayBySlug(string $slug): ?EditorialEssayView
    {
        $key = $this->versionedKey('editorial_essays.slug.'.hash('sha256', $slug));
        $cached = $this->cache->get($key);

        if ($cached instanceof EditorialEssayView) {
            return $cached;
        }

        // Do not cache unknown-slug misses to prevent unbounded cache key flooding.
        $essay = $this->inner->editorialEssayBySlug($slug);
        if ($essay !== null) {
            $this->cache->put($key, $essay, self::TTL_SECONDS);
        }

        return $essay;
    }

    /**
     * @return list<SitemapEntryView>
     */
    public function sitemapEntries(): array
    {
        /** @var list<SitemapEntryView> $cached */
        $cached = $this->cache->remember(
            $this->versionedKey('sitemap_entries'),
            self::TTL_SECONDS,
            fn (): array => $this->inner->sitemapEntries(),
        );

        return $cached;
    }

    public function invalidate(): void
    {
        // Bump a single monotonic version key so invalidation works without cache tags across database/array stores.
        $current = $this->currentVersion();
        $this->cache->forever(self::VERSION_KEY, $current + 1);
    }

    private function versionedKey(string $suffix): string
    {
        return sprintf('archive.s%d.v%d.%s', self::CACHE_SCHEMA, $this->currentVersion(), $suffix);
    }

    private function currentVersion(): int
    {
        $raw = $this->cache->get(self::VERSION_KEY, 1);

        return is_int($raw) && $raw >= 1 ? $raw : 1;
    }
}
