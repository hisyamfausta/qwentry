<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dashboard path
    |--------------------------------------------------------------------------
    |
    | The URL prefix where the dashboard is served. Change this to move the
    | dashboard without editing routes. Set to false to disable the route.
    |
    */

    'path' => env('QWENTRY_UI_PATH', 'qwentry'),

    /*
    |--------------------------------------------------------------------------
    | Middleware
    |--------------------------------------------------------------------------
    |
    | The middleware applied to the dashboard route group. Add "auth", a
    | policy gate, or IP restriction before deploying to production.
    |
    | Example: ['web', 'auth', 'can:view-qwentry-dashboard']
    |
    */

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Poll interval (milliseconds)
    |--------------------------------------------------------------------------
    |
    | How often the dashboard fetches fresh data from the server via Livewire
    | polling. Lower values feel more real-time but increase server load.
    |
    */

    'poll_interval_ms' => (int) env('QWENTRY_UI_POLL_MS', 3000),

];
