<?php

namespace Qwentry\Qwentry\UI;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class UIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/qwentry-ui.php', 'qwentry-ui');
    }

    public function boot(): void
    {
        $this->registerViews();
        $this->registerRoutes();
        $this->registerPublishable();
    }

    private function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'qwentry-ui');

        Livewire::component('qwentry-dashboard', \Qwentry\Qwentry\UI\Livewire\Dashboard::class);
    }

    private function registerRoutes(): void
    {
        $path = config('qwentry-ui.path');

        if ($path === false || $path === '') {
            return;
        }

        $middleware = config('qwentry-ui.middleware', ['web']);

        Route::group([
            'prefix' => $path,
            'as' => 'qwentry.',
            'middleware' => $middleware,
        ], function (): void {
            Route::get('/', \Qwentry\Qwentry\UI\Livewire\Dashboard::class)
                ->name('dashboard');
        });
    }

    private function registerPublishable(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../../config/qwentry-ui.php' => config_path('qwentry-ui.php'),
        ], 'qwentry-ui-config');

        $this->publishes([
            __DIR__ . '/../../resources/dist/qwentry-ui.css' => public_path('vendor/qwentry-ui/qwentry-ui.css'),
        ], 'qwentry-ui-assets');
    }
}
