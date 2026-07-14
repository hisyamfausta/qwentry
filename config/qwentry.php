<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Connections to watch
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of queue connections to monitor. Leave empty to
    | watch all connections (equivalent to the application's default).
    |
    */

    'watch' => [
        'connections' => explode(',', env('QWENTRY_CONNECTIONS', '')),
        'queues' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage driver
    |--------------------------------------------------------------------------
    |
    | Choose how snapshot data is stored: "database" (durable, queryable,
    | requires a migration) or "cache" (zero migrations, rolling window).
    |
    */

    'driver' => env('QWENTRY_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Database driver settings
    |--------------------------------------------------------------------------
    |
    | The database connection the Qwentry tables live on. Null uses the
    | application's default connection.
    |
    */

    'database' => [
        'connection' => env('QWENTRY_DB_CONNECTION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache driver settings
    |--------------------------------------------------------------------------
    |
    | The cache store and TTL (in seconds) used when the "cache" driver
    | is active.
    |
    */

    'cache' => [
        'store' => env('QWENTRY_CACHE_STORE'),
        'ttl' => (int) env('QWENTRY_CACHE_TTL', 3600),
    ],

    /*
    |--------------------------------------------------------------------------
    | Heartbeat settings
    |--------------------------------------------------------------------------
    |
    | interval — seconds between throttled idle heartbeats.
    | offline_after — seconds after which a worker is considered offline.
    |
    */

    'heartbeat' => [
        'interval' => (int) env('QWENTRY_HEARTBEAT_INTERVAL', 5),
        'offline_after' => (int) env('QWENTRY_OFFLINE_AFTER', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | Hours to keep job log entries before qwentry:prune deletes them.
    |
    */

    'retention_hours' => (int) env('QWENTRY_RETENTION_HOURS', 24),

    /*
    |--------------------------------------------------------------------------
    | Alert thresholds
    |--------------------------------------------------------------------------
    |
    | Used by "qwentry:status --alert" — the command exits non-zero when any
    | threshold is breached. Null disables the check.
    |
    */

    'alerts' => [
        'max_pending' => env('QWENTRY_ALERT_MAX_PENDING') !== null
            ? (int) env('QWENTRY_ALERT_MAX_PENDING')
            : null,
        'max_failed' => env('QWENTRY_ALERT_MAX_FAILED') !== null
            ? (int) env('QWENTRY_ALERT_MAX_FAILED')
            : null,
        'min_workers' => env('QWENTRY_ALERT_MIN_WORKERS') !== null
            ? (int) env('QWENTRY_ALERT_MIN_WORKERS')
            : null,
    ],

    /*
    |--------------------------------------------------------------------------
    | JSON API endpoint
    |--------------------------------------------------------------------------
    |
    | Expose a GET route that returns the current snapshot as JSON. Set path
    | to false to disable. The middleware array protects the endpoint — use
    | "api" for token-based auth, or add your own guards.
    |
    */

    'api' => [
        'path' => env('QWENTRY_API_PATH', 'qwentry/snapshot'),
        'middleware' => ['api'],
    ],

];
