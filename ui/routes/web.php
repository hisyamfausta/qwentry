<?php

use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => config('qwentry-ui.path', 'qwentry'),
    'as' => 'qwentry.',
    'middleware' => config('qwentry-ui.middleware', ['web']),
], function (): void {
    Route::get('/', \Qwentry\QwentryUI\Livewire\Dashboard::class)
        ->name('dashboard');
});
