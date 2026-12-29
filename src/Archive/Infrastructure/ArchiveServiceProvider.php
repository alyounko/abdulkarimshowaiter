<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Src\Archive\Application\ArchiveCatalog;
use Src\Archive\Application\ArchiveContentSync;
use Src\Archive\Application\ArchiveSearch;
use Src\Archive\Application\ImportLegacyProse;
use Src\Archive\Application\LegacyRedirectResolver;
use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Application\Port\ContentFilesWriter;
use Src\Archive\Application\Port\ContentSourceReader;
use Src\Archive\Application\Port\LegacyDatabaseReader;
use Src\Archive\Application\Port\LegacyRedirectMapReader;
use Src\Archive\Application\Redirect\DefaultLegacyRedirectResolver;
use Src\Archive\Application\Seo\StructuredDataBuilder;
use Src\Archive\Domain\Text\WordPressHtmlCleaner;
use Src\Archive\Infrastructure\Console\ArchiveImportLegacyCommand;
use Src\Archive\Infrastructure\Console\ArchiveSyncCommand;
use Src\Archive\Infrastructure\Content\FilesystemContentFilesWriter;
use Src\Archive\Infrastructure\Content\FrontmatterParser;
use Src\Archive\Infrastructure\Content\LegacyPublicationExtractor;
use Src\Archive\Infrastructure\Content\YamlContentSourceReader;
use Src\Archive\Infrastructure\Http\PublicationPdfFileResolver;
use Src\Archive\Infrastructure\Import\SqliteLegacyDatabaseReader;
use Src\Archive\Infrastructure\Persistence\EloquentArchiveContentWriter;
use Src\Archive\Infrastructure\Query\CachedArchiveCatalog;
use Src\Archive\Infrastructure\Query\CachedLegacyRedirectMapReader;
use Src\Archive\Infrastructure\Query\EloquentArchiveCatalog;
use Src\Archive\Infrastructure\Query\EloquentArchiveSearch;
use Src\Archive\Infrastructure\Query\EloquentLegacyRedirectMapReader;

final class ArchiveServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WordPressHtmlCleaner::class);
        $this->app->singleton(LegacyPublicationExtractor::class);
        $this->app->singleton(EloquentArchiveContentWriter::class);
        $this->app->singleton(EloquentArchiveCatalog::class);
        $this->app->singleton(EloquentArchiveSearch::class);
        $this->app->singleton(EloquentLegacyRedirectMapReader::class);

        $this->app->singleton(FrontmatterParser::class, static function (Application $app): FrontmatterParser {
            /** @var WordPressHtmlCleaner $cleaner */
            $cleaner = $app->make(WordPressHtmlCleaner::class);

            return new FrontmatterParser($cleaner);
        });

        $this->app->singleton(SqliteLegacyDatabaseReader::class, static function (Application $app): SqliteLegacyDatabaseReader {
            /** @var LegacyPublicationExtractor $extractor */
            $extractor = $app->make(LegacyPublicationExtractor::class);

            return new SqliteLegacyDatabaseReader(
                publicationExtractor: $extractor,
                curatedPublicationsDirectory: public_path('media/publications'),
            );
        });

        $this->app->singleton(YamlContentSourceReader::class, static function (Application $app): YamlContentSourceReader {
            /** @var FrontmatterParser $parser */
            $parser = $app->make(FrontmatterParser::class);
            /** @var WordPressHtmlCleaner $cleaner */
            $cleaner = $app->make(WordPressHtmlCleaner::class);

            return new YamlContentSourceReader($parser, $cleaner);
        });

        $this->app->singleton(FilesystemContentFilesWriter::class, static function (Application $app): FilesystemContentFilesWriter {
            /** @var LegacyPublicationExtractor $extractor */
            $extractor = $app->make(LegacyPublicationExtractor::class);

            return new FilesystemContentFilesWriter(
                curatedContentDirectory: base_path('content'),
                publicationExtractor: $extractor,
            );
        });

        $this->app->singleton(PublicationPdfFileResolver::class, static function (): PublicationPdfFileResolver {
            return new PublicationPdfFileResolver(
                publicRoot: public_path(),
                publicationsDirectory: public_path('media/publications'),
            );
        });

        $this->app->bind(ContentSourceReader::class, YamlContentSourceReader::class);
        $this->app->bind(ArchiveContentWriter::class, EloquentArchiveContentWriter::class);
        $this->app->bind(LegacyDatabaseReader::class, SqliteLegacyDatabaseReader::class);
        $this->app->bind(ContentFilesWriter::class, FilesystemContentFilesWriter::class);

        $this->app->singleton(CachedArchiveCatalog::class, static function (Application $app): CachedArchiveCatalog {
            /** @var EloquentArchiveCatalog $inner */
            $inner = $app->make(EloquentArchiveCatalog::class);
            /** @var CacheFactory $cacheFactory */
            $cacheFactory = $app->make(CacheFactory::class);

            return new CachedArchiveCatalog($inner, $cacheFactory->store());
        });

        $this->app->bind(ArchiveCatalog::class, CachedArchiveCatalog::class);
        $this->app->bind(ArchiveCacheInvalidator::class, CachedArchiveCatalog::class);
        $this->app->bind(ArchiveSearch::class, EloquentArchiveSearch::class);

        $this->app->singleton(CachedLegacyRedirectMapReader::class, static function (Application $app): CachedLegacyRedirectMapReader {
            /** @var EloquentLegacyRedirectMapReader $inner */
            $inner = $app->make(EloquentLegacyRedirectMapReader::class);
            /** @var CacheFactory $cacheFactory */
            $cacheFactory = $app->make(CacheFactory::class);

            return new CachedLegacyRedirectMapReader($inner, $cacheFactory->store());
        });

        $this->app->bind(LegacyRedirectMapReader::class, CachedLegacyRedirectMapReader::class);
        $this->app->bind(LegacyRedirectResolver::class, DefaultLegacyRedirectResolver::class);

        $this->app->bind(StructuredDataBuilder::class, static function (): StructuredDataBuilder {
            $appUrl = config('app.url');

            return new StructuredDataBuilder(
                is_string($appUrl) && $appUrl !== '' ? $appUrl : 'http://localhost',
            );
        });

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

        $this->app->singleton(ImportLegacyProse::class, static function (Application $app): ImportLegacyProse {
            /** @var LegacyDatabaseReader $legacyReader */
            $legacyReader = $app->make(LegacyDatabaseReader::class);
            /** @var WordPressHtmlCleaner $cleaner */
            $cleaner = $app->make(WordPressHtmlCleaner::class);
            /** @var ContentFilesWriter $filesWriter */
            $filesWriter = $app->make(ContentFilesWriter::class);
            /** @var ArchiveContentSync $contentSync */
            $contentSync = $app->make(ArchiveContentSync::class);

            $configuredSqlitePath = config('archive.legacy_sqlite_path');
            $defaultSourcePath = is_string($configuredSqlitePath) && trim($configuredSqlitePath) !== ''
                ? $configuredSqlitePath
                : base_path('database.sqlite');

            $configuredMediaRoot = config('archive.legacy_media_root');
            $defaultMediaSourceRoot = is_string($configuredMediaRoot) && trim($configuredMediaRoot) !== ''
                ? $configuredMediaRoot
                : null;

            return new ImportLegacyProse(
                legacyReader: $legacyReader,
                cleaner: $cleaner,
                filesWriter: $filesWriter,
                contentSync: $contentSync,
                defaultSourcePath: $defaultSourcePath,
                defaultOutputDirectory: base_path('content'),
                defaultMediaSourceRoot: $defaultMediaSourceRoot,
            );
        });
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(database_path('migrations/archive'));

        if ($this->app->runningInConsole()) {
            $this->commands([
                ArchiveSyncCommand::class,
                ArchiveImportLegacyCommand::class,
            ]);
        }
    }
}
