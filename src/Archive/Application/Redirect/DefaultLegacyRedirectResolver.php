<?php

declare(strict_types=1);

namespace Src\Archive\Application\Redirect;

use Src\Archive\Application\LegacyRedirectResolver;
use Src\Archive\Application\Port\LegacyRedirectMapReader;
use Src\Archive\Domain\Redirect\LegacySlugNormalizer;

final readonly class DefaultLegacyRedirectResolver implements LegacyRedirectResolver
{
    /**
     * Static canonical targets for legacy hub pages and leaked attachment slugs.
     *
     * @var array<string, string>
     */
    private const STATIC_SLUG_TARGETS = [
        'about' => '/about',
        'literature-works' => '/literature',
        'books' => '/books',
        'dawawin' => '/diwans',
        'articles' => '/articles',
        'poems' => '/poems',
        'art-works' => '/artworks',
        'ai-portraits' => '/ai-portraits',
        'interviews' => '/interviews',
        'contact-us' => '/contact',
        'privacy-policy' => '/privacy',
        'artwork-76' => '/artworks',
        'artwork-77' => '/artworks',
    ];

    public function __construct(
        private LegacyRedirectMapReader $mapReader,
    ) {}

    public function resolveSlug(string $rawSlug, ?string $viewMode = null): ?string
    {
        $candidates = LegacySlugNormalizer::candidates($rawSlug);
        if ($candidates === []) {
            return null;
        }

        foreach ($candidates as $candidate) {
            if (isset(self::STATIC_SLUG_TARGETS[$candidate])) {
                return self::appendViewMode(self::STATIC_SLUG_TARGETS[$candidate], $viewMode);
            }
        }

        $target = $this->mapReader->read()->findSlugTarget($candidates);
        if ($target === null) {
            return null;
        }

        return self::appendViewMode($target, $viewMode);
    }

    public function resolvePdfReader(string $rawFile, ?string $viewMode = null): ?string
    {
        $publicationSlug = $this->resolvePublicationSlug($rawFile);
        if ($publicationSlug === null) {
            return null;
        }

        return self::appendViewMode('/publications/'.$publicationSlug.'/read', $viewMode);
    }

    public function resolvePdfDownload(string $rawFile): ?string
    {
        $publicationSlug = $this->resolvePublicationSlug($rawFile);
        if ($publicationSlug === null) {
            return null;
        }

        return '/publications/'.$publicationSlug.'/download';
    }

    public function resolveLegacyPath(string $path, ?string $viewMode = null): ?string
    {
        $normalized = LegacySlugNormalizer::normalize($path);
        if ($normalized === '') {
            return null;
        }

        if ($normalized === 'index.php') {
            return self::appendViewMode('/', $viewMode);
        }

        return $this->resolveSlug($path, $viewMode);
    }

    private function resolvePublicationSlug(string $rawFile): ?string
    {
        $normalizedPath = LegacySlugNormalizer::normalizePdfPath($rawFile);
        if ($normalizedPath === null) {
            return null;
        }

        return $this->mapReader->read()->findPublicationSlugByPdfPath($normalizedPath);
    }

    private static function appendViewMode(string $target, ?string $viewMode): string
    {
        $normalizedViewMode = LegacySlugNormalizer::normalizeViewMode($viewMode);
        if ($normalizedViewMode === null) {
            return $target;
        }

        return $target.'?view='.$normalizedViewMode;
    }
}
