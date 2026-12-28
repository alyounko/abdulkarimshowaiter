<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\ArchiveContentSync;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Application\Port\ContentSourceReader;
use Src\Archive\Infrastructure\Console\ArchiveSyncCommand;
use Src\Archive\Infrastructure\Content\YamlContentSourceReader;
use Src\Archive\Infrastructure\Persistence\EloquentArchiveContentWriter;
use Src\Archive\Infrastructure\Query\CachedArchiveCatalog;
use Src\Archive\Infrastructure\Query\EloquentArchiveCatalog;

final class ArchiveServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(YamlContentSourceReader::class);
        $this->app->singleton(EloquentArchiveContentWriter::class);
        $this->app->singleton(EloquentArchiveCatalog::class);

        $this->app->bind(ContentSourceReader::class, YamlContentSourceReader::class);
        $this->app->bind(ArchiveContentWriter::class, EloquentArchiveContentWriter::class);

        $this->app->singleton(CachedArchiveCatalog::class, static function (Application $app): CachedArchiveCatalog {
            /** @var EloquentArchiveCatalog $inner */
            $inner = $app->make(EloquentArchiveCatalog::class);
            /** @var CacheFactory $cacheFactory */
            $cacheFactory = $app->make(CacheFactory::class);

            return new CachedArchiveCatalog($inner, $cacheFactory->store());
        });

        $this->app->bind(ArchiveCatalog::class, CachedArchiveCatalog::class);
        $this->app->bind(ArchiveCacheInvalidator::class, CachedArchiveCatalog::class);

        $this->app->singleton(ArchiveContentSync::class, static function (Application $app): ArchiveContentSync {
            /** @var ContentSourceReader $reader */
            $reader = $app->make(ContentSourceReader::class);
            /** @var ArchiveContentWriter $writer */
            $writer = $app->make(ArchiveContentWriter::class);
            /** @var ArchiveCacheInvalidator $invalidator */
            $invalidator = $app->make(ArchiveCacheInvalidator::class);

            return new ArchiveContentSync(
                reader: $reader,
                writer: $writer,
                cacheInvalidator: $invalidator,
                defaultContentDirectory: base_path('content'),
            );
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(database_path('migrations/archive'));

        if ($this->app->runningInConsole()) {
            $this->commands([
                ArchiveSyncCommand::class,
            ]);
        }
    }
}
