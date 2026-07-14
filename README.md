# Qwentry

(Queue Worker Sentry)

A minimal, real-time monitoring tool for Laravel queue workers. Install one package, optionally run a migration, and see what your workers are doing — via CLI, a JSON API, or a Livewire dashboard.

Qwentry listens to Laravel's native queue events — no changes to your job classes, no separate daemon to run. Works with any queue driver (database, Redis, SQS, Beanstalkd, etc.).

## Installation

```bash
composer require qwentry/qwentry
```

Choose a storage driver in `.env`:

```env
# Durable, queryable, needs a migration:
QWENTRY_DRIVER=database

# OR: zero migrations, rolling window of recent activity:
QWENTRY_DRIVER=cache
```

If you chose `database`:

```bash
php artisan vendor:publish --tag=qwentry-migrations
php artisan migrate
```

### Dashboard (optional)

The dashboard requires Livewire:

```bash
composer require livewire/livewire
```

Then visit `/qwentry`. Remember to add auth middleware before deploying.

## Quick Start

```bash
composer require qwentry/qwentry
php artisan vendor:publish --tag=qwentry-migrations
php artisan migrate
php artisan qwentry:watch
```

## CLI Commands

| Command | Description | Key options |
|---|---|---|
| `qwentry:watch` | Live, auto-refreshing terminal dashboard | `--interval=2`, `--once` |
| `qwentry:status` | One-shot snapshot | `--json`, `--alert` |
| `qwentry:prune` | Delete old job logs | `--hours=` |

### Scheduling

```php
// app/Console/Kernel.php
$schedule->command('qwentry:status --alert')
    ->everyFiveMinutes()
    ->emailOutputOnFailure('ops@example.com');

$schedule->command('qwentry:prune')->hourly();
```

## JSON API

A JSON endpoint is available by default:

```
GET /qwentry/snapshot
```

Response:

```json
{
    "pending": 3,
    "processing": 1,
    "failed": 0,
    "throughput": 42,
    "workers": [
        {
            "worker_id": "app-server:12345",
            "hostname": "app-server",
            "pid": 12345,
            "status": "idle",
            "memory_kb": 65536,
            "jobs_processed": 1024,
            "jobs_failed": 2,
            "online": true,
            "last_heartbeat": "2025-01-14T12:00:00.000000Z"
        }
    ],
    "recent_jobs": [
        {
            "id": 1,
            "connection": "redis",
            "queue": "default",
            "job": "App\\Jobs\\SendEmail",
            "status": "processed",
            "runtime_ms": 142,
            "exception": null,
            "started_at": "2025-01-14T12:00:00.000000Z",
            "completed_at": "2025-01-14T12:00:00.142000Z",
            "created_at": "2025-01-14T12:00:00.000000Z"
        }
    ]
}
```

### Building a Custom Dashboard

Poll the JSON endpoint from any frontend:

```js
async function fetchSnapshot() {
    const res = await fetch('/qwentry/snapshot');
    return await res.json();
}

setInterval(fetchSnapshot, 3000);
```

Or use `SnapshotStore` directly in PHP:

```php
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

$snapshot = app(SnapshotStore::class)->getSnapshot();

echo $snapshot->pending;      // int
echo $snapshot->processing;   // int
echo $snapshot->failed;       // int
echo $snapshot->throughput;   // int (jobs/min)
print_r($snapshot->workers);  // array
print_r($snapshot->recentJobs); // array
```

## Configuration

| Key | Env var | Default | Description |
|---|---|---|---|
| `watch.connections` | `QWENTRY_CONNECTIONS` | `QUEUE_CONNECTION` value | Comma-separated connections to watch |
| `driver` | `QWENTRY_DRIVER` | `database` | `database` or `cache` |
| `database.connection` | `QWENTRY_DB_CONNECTION` | `null` | DB connection for qwentry tables |
| `cache.store` | `QWENTRY_CACHE_STORE` | `null` | Cache store for cache driver |
| `cache.ttl` | `QWENTRY_CACHE_TTL` | `3600` | Cache TTL in seconds |
| `heartbeat.interval` | `QWENTRY_HEARTBEAT_INTERVAL` | `5` | Seconds between idle heartbeats |
| `heartbeat.offline_after` | `QWENTRY_OFFLINE_AFTER` | `30` | Seconds before a worker is considered offline |
| `retention_hours` | `QWENTRY_RETENTION_HOURS` | `24` | Hours before prune deletes logs |
| `alerts.max_pending` | `QWENTRY_ALERT_MAX_PENDING` | `null` | Alert threshold for pending jobs |
| `alerts.max_failed` | `QWENTRY_ALERT_MAX_FAILED` | `null` | Alert threshold for failed jobs |
| `alerts.min_workers` | `QWENTRY_ALERT_MIN_WORKERS` | `null` | Alert threshold for online workers |
| `api.path` | `QWENTRY_API_PATH` | `qwentry/snapshot` | JSON API endpoint path (set to `false` to disable) |
| `api.middleware` | — | `['api']` | Middleware for the JSON API endpoint |

### Dashboard config (`config/qwentry-ui.php`)

Publish with:

```bash
php artisan vendor:publish --tag=qwentry-ui-config
```

| Key | Env var | Default | Description |
|---|---|---|---|
| `path` | `QWENTRY_UI_PATH` | `qwentry` | URL prefix for the dashboard |
| `middleware` | — | `['web']` | Route middleware |
| `poll_interval_ms` | `QWENTRY_UI_POLL_MS` | `3000` | Polling interval in ms |

## Securing the Dashboard

The dashboard ships with only the `web` middleware. Before deploying, publish the config and lock it down:

```bash
php artisan vendor:publish --tag=qwentry-ui-config
```

```php
// config/qwentry-ui.php
'middleware' => ['web', 'auth', 'can:view-qwentry-dashboard'],
```

The JSON API uses `['api']` middleware by default. Add your own auth:

```php
// config/qwentry.php
'api' => [
    'path' => 'qwentry/snapshot',
    'middleware' => ['api', 'auth:sanctum'],
],
```

## Storage Drivers

| | `database` | `cache` |
|---|---|---|
| Setup | Requires migration | None |
| History | Everything until pruned | Rolling window (200 events) |
| Best for | Historical data, queryable | Minimal installs, ephemeral filesystems |

## Testing

```bash
vendor/bin/phpunit --testsuite Qwentry

vendor/bin/phpunit --testsuite QwentryUI
```

## License

MIT
