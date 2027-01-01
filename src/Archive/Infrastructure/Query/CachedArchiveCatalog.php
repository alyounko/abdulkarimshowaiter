<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Query;

use Closure;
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
use Throwable;

final class CachedArchiveCatalog implements ArchiveCacheInvalidator, ArchiveCatalog
{
    public const VERSION_KEY = 'archive.cache_version';

    // Bump when a cached view DTO changes shape, so a deploy never reads stale serialized objects.
    private const CACHE_SCHEMA = 1;

    private const NOT_FOUND_SENTINEL = '__NOT_FOUND__';

    private const TTL_SECONDS = 3600;

    private ?int $resolvedVersion = null;

    public function __construct(
        private readonly ArchiveCatalog $inner,
        private readonly CacheRepository $cache,
    ) {}

    public function homePage(): HomePageView
    {
        return $this->rememberSafely(
            'home_page',
            fn (): HomePageView => $this->inner->homePage(),
            static fn (mixed $value): bool => $value instanceof HomePageView,
        );
    }

    public function authorProfile(): ?AuthorProfileView
    {
        $cached = $this->rememberSafely(
            'author_profile',
            fn (): AuthorProfileView|string => $this->inner->authorProfile() ?? self::NOT_FOUND_SENTINEL,
            static fn (mixed $value): bool => $value instanceof AuthorProfileView || $value === self::NOT_FOUND_SENTINEL,
        );

        return $cached instanceof AuthorProfileView ? $cached : null;
    }

    public function privacyPolicy(): ?PrivacyPolicyView
    {
        $cached = $this->rememberSafely(
            'privacy_policy',
            fn (): PrivacyPolicyView|string => $this->inner->privacyPolicy() ?? self::NOT_FOUND_SENTINEL,
            static fn (mixed $value): bool => $value instanceof PrivacyPolicyView || $value === self::NOT_FOUND_SENTINEL,
        );

        return $cached instanceof PrivacyPolicyView ? $cached : null;
    }

    public function books(): array
    {
        /** @var list<PublicationView> */
        return $this->rememberSafely(
            'publications.books',
            fn (): array => $this->inner->books(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    public function diwans(): array
    {
        /** @var list<PublicationView> */
        return $this->rememberSafely(
            'publications.diwans',
            fn (): array => $this->inner->diwans(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    public function publicationBySlug(string $slug): ?PublicationView
    {
        return $this->getOrPutFoundSafely(
            'publications.slug.'.hash('sha256', $slug),
            fn (): ?PublicationView => $this->inner->publicationBySlug($slug),
            static fn (mixed $value): bool => $value instanceof PublicationView,
        );
    }

    /**
     * @return list<GalleryItemView>
     */
    public function artworks(): array
    {
        /** @var list<GalleryItemView> */
        return $this->rememberSafely(
            'gallery.artworks',
            fn (): array => $this->inner->artworks(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    /**
     * @return list<GalleryItemView>
     */
    public function aiPortraits(): array
    {
        /** @var list<GalleryItemView> */
        return $this->rememberSafely(
            'gallery.ai_portraits',
            fn (): array => $this->inner->aiPortraits(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    /**
     * @return list<InterviewView>
     */
    public function interviews(): array
    {
        /** @var list<InterviewView> */
        return $this->rememberSafely(
            'interviews',
            fn (): array => $this->inner->interviews(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    /**
     * @return list<ArticleSummaryView>
     */
    public function articles(): array
    {
        /** @var list<ArticleSummaryView> */
        return $this->rememberSafely(
            'articles.index',
            fn (): array => $this->inner->articles(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    public function articleBySlug(string $slug): ?ArticleView
    {
        return $this->getOrPutFoundSafely(
            'articles.slug.'.hash('sha256', $slug),
            fn (): ?ArticleView => $this->inner->articleBySlug($slug),
            static fn (mixed $value): bool => $value instanceof ArticleView,
        );
    }

    public function writingsPage(int $page, int $perPage = 12): WritingsPageView
    {
        $normalizedPage = max(1, $page);
        $normalizedPerPage = max(1, $perPage);
        $suffix = sprintf('writings.p%d.n%d', $normalizedPage, $normalizedPerPage);

        try {
            $key = $this->versionedKey($suffix);
            $cached = $this->cache->get($key);
            if ($cached instanceof WritingsPageView) {
                return $cached;
            }
        } catch (Throwable) {
            return $this->inner->writingsPage($normalizedPage, $normalizedPerPage);
        }

        $result = $this->inner->writingsPage($normalizedPage, $normalizedPerPage);
        if ($result->items !== [] || $normalizedPage === 1) {
            try {
                $this->cache->put($key, $result, self::TTL_SECONDS);
            } catch (Throwable) {
                // Degrade gracefully if cache store is transiently locked or unavailable.
            }
        }

        return $result;
    }

    /**
     * @return list<PoetryLetterSummaryView>
     */
    public function poetryLetters(): array
    {
        /** @var list<PoetryLetterSummaryView> */
        return $this->rememberSafely(
            'poetry_letters',
            fn (): array => $this->inner->poetryLetters(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    public function poetryLetterBySlug(string $slug): ?PoetryLetterView
    {
        return $this->getOrPutFoundSafely(
            'poetry_letters.slug.'.hash('sha256', $slug),
            fn (): ?PoetryLetterView => $this->inner->poetryLetterBySlug($slug),
            static fn (mixed $value): bool => $value instanceof PoetryLetterView,
        );
    }

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssays(): array
    {
        /** @var list<EditorialEssaySummaryView> */
        return $this->rememberSafely(
            'editorial_essays.all',
            fn (): array => $this->inner->editorialEssays(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    /**
     * @return list<EditorialEssaySummaryView>
     */
    public function editorialEssaysForHub(EditorialEssayHub $hub): array
    {
        /** @var list<EditorialEssaySummaryView> */
        return $this->rememberSafely(
            'editorial_essays.hub.'.$hub->value,
            fn (): array => $this->inner->editorialEssaysForHub($hub),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    public function editorialEssayBySlug(string $slug): ?EditorialEssayView
    {
        return $this->getOrPutFoundSafely(
            'editorial_essays.slug.'.hash('sha256', $slug),
            fn (): ?EditorialEssayView => $this->inner->editorialEssayBySlug($slug),
            static fn (mixed $value): bool => $value instanceof EditorialEssayView,
        );
    }

    /**
     * @return list<SitemapEntryView>
     */
    public function sitemapEntries(): array
    {
        /** @var list<SitemapEntryView> */
        return $this->rememberSafely(
            'sitemap_entries',
            fn (): array => $this->inner->sitemapEntries(),
            static fn (mixed $value): bool => is_array($value),
        );
    }

    public function invalidate(): void
    {
        // Bump a single monotonic version key so invalidation works without cache tags across database/array stores.
        $this->resolvedVersion = null;
        $next = $this->currentVersion() + 1;
        $this->cache->forever(self::VERSION_KEY, $next);
        $this->resolvedVersion = $next;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $resolver
     * @param  Closure(mixed): bool  $isValid
     * @return T
     */
    private function rememberSafely(string $suffix, Closure $resolver, Closure $isValid): mixed
    {
        try {
            $key = $this->versionedKey($suffix);
            $cached = $this->cache->get($key);
            if ($isValid($cached)) {
                /** @var T $cached */
                return $cached;
            }
        } catch (Throwable) {
            return $resolver();
        }

        $value = $resolver();

        try {
            $this->cache->put($key, $value, self::TTL_SECONDS);
        } catch (Throwable) {
            // Serve freshly queried value cleanly if cache write fails under transient load.
        }

        return $value;
    }

    /**
     * Cache only non-null hits so unknown-slug probes never flood the cache store.
     *
     * @template T of object
     *
     * @param  Closure(): ?T  $resolver
     * @param  Closure(mixed): bool  $isValid
     * @return ?T
     */
    private function getOrPutFoundSafely(string $suffix, Closure $resolver, Closure $isValid): ?object
    {
        try {
            $key = $this->versionedKey($suffix);
            $cached = $this->cache->get($key);
            if ($isValid($cached)) {
                /** @var T $cached */
                return $cached;
            }
        } catch (Throwable) {
            return $resolver();
        }

        $resolved = $resolver();
        if ($resolved !== null) {
            try {
                $this->cache->put($key, $resolved, self::TTL_SECONDS);
            } catch (Throwable) {
                // Degrade gracefully when cache store is transiently unavailable.
            }
        }

        return $resolved;
    }

    private function versionedKey(string $suffix): string
    {
        return sprintf('archive.s%d.v%d.%s', self::CACHE_SCHEMA, $this->currentVersion(), $suffix);
    }

    private function currentVersion(): int
    {
        if ($this->resolvedVersion !== null) {
            return $this->resolvedVersion;
        }

        $raw = $this->cache->get(self::VERSION_KEY, 1);
        $this->resolvedVersion = is_int($raw) && $raw >= 1 ? $raw : 1;

        return $this->resolvedVersion;
    }
}
