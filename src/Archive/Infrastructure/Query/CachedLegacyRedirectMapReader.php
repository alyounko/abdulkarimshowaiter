<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Query;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Src\Archive\Application\Port\LegacyRedirectMapReader;
use Src\Archive\Application\Redirect\LegacyRedirectMap;

final readonly class CachedLegacyRedirectMapReader implements LegacyRedirectMapReader
{
    private const CACHE_SCHEMA = 1;

    private const TTL_SECONDS = 3600;

    public function __construct(
        private LegacyRedirectMapReader $inner,
        private CacheRepository $cache,
    ) {}

    public function read(): LegacyRedirectMap
    {
        /** @var LegacyRedirectMap $map */
        $map = $this->cache->remember(
            $this->versionedKey(),
            self::TTL_SECONDS,
            fn (): LegacyRedirectMap => $this->inner->read(),
        );

        return $map;
    }

    private function versionedKey(): string
    {
        $raw = $this->cache->get(CachedArchiveCatalog::VERSION_KEY, 1);
        $version = is_int($raw) && $raw >= 1 ? $raw : 1;

        return sprintf('archive.s%d.v%d.legacy_redirect_map', self::CACHE_SCHEMA, $version);
    }
}
