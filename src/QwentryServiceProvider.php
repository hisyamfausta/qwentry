<?php

namespace Qwentry\Qwentry;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Qwentry\Qwentry\Console\Commands\PruneCommand;
use Qwentry\Qwentry\Console\Commands\StatusCommand;
use Qwentry\Qwentry\Console\Commands\WatchCommand;
use Qwentry\Qwentry\Listeners\QueueEventSubscriber;
use Qwentry\Qwentry\Support\CacheSnapshotStore;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;
use Qwentry\Qwentry\Support\DatabaseSnapshotStore;

class QwentryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/qwentry.php', 'qwentry');

        $this->enforceConfigBounds();

        $this->app->bind(SnapshotStore::class, function () {
            return match (config('qwentry.driver')) {
                'cache' => new CacheSnapshotStore(),
                default => new DatabaseSnapshotStore(),
            };
        });

        $this->app->singleton(QueueEventSubscriber::class);
    }

    public function boot(): void
    {
        $this->registerPublishable();
        $this->registerCommands();
        $this->registerEventSubscription();
        $this->registerApiRoute();
    }

    private function enforceConfigBounds(): void
    {
        config()->set('qwentry.retention_hours', max(1, (int) config('qwentry.retention_hours')));
        config()->set('qwentry.heartbeat.interval', max(1, (int) config('qwentry.heartbeat.interval')));
        config()->set('qwentry.heartbeat.offline_after', max(1, (int) config('qwentry.heartbeat.offline_after')));
    }

    private function registerPublishable(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/qwentry.php' => config_path('qwentry.php'),
        ], 'qwentry-config');

        $this->publishes([
            __DIR__ . '/../database/migrations/' => database_path('migrations'),
        ], 'qwentry-migrations');
    }

    private function registerCommands(): void
    {
        $this->commands([
            WatchCommand::class,
            StatusCommand::class,
            PruneCommand::class,
        ]);
    }

    private function registerEventSubscription(): void
    {
        $events = $this->app['events'];

        $events->subscribe(QueueEventSubscriber::class);
    }

    private function registerApiRoute(): void
    {
        $path = config('qwentry.api.path');

        if ($path === false || $path === '') {
            return;
        }

        $middleware = config('qwentry.api.middleware', ['api']);

        Route::get($path, function () {
            return app(SnapshotStore::class)->getSnapshot()->toArray();
        })->middleware($middleware)->name('qwentry.snapshot');
    }
}
