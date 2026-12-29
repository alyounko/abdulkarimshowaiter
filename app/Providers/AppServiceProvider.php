<?php

declare(strict_types=1);

namespace App\Providers;

use App\Console\Commands\ArchiveExportSqlCommand;
use App\Infrastructure\Export\MariaDbSqlExporter;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MariaDbSqlExporter::class, static function (Application $app): MariaDbSqlExporter {
            /** @var ConnectionInterface $connection */
            $connection = $app->make(ConnectionInterface::class);

            return new MariaDbSqlExporter($connection);
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ArchiveExportSqlCommand::class,
            ]);
        }
    }
}
