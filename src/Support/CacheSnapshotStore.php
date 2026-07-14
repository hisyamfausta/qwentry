<?php

namespace Qwentry\Qwentry\Support;

use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Qwentry\Qwentry\Support\Contracts\Snapshot;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class CacheSnapshotStore implements SnapshotStore
{
    private Repository $cache;

    private int $ttl;

    private string $prefix;

    public function __construct()
    {
        $store = config('qwentry.cache.store');
        $this->cache = $store ? Cache::store($store) : Cache::store();
        $this->ttl = config('qwentry.cache.ttl', 3600);
        $this->prefix = config('app.name', 'qwentry');
    }

    public function recordQueued(string $connection, string $queue, string $job): void
    {
        $this->incrementCounter('pending');
        $this->pushRecentJob($connection, $queue, $job, 'pending');
    }

    public function recordProcessing(string $connection, string $queue, string $job): void
    {
        $this->decrementCounter('pending');
        $this->incrementCounter('processing');
    }

    public function recordProcessed(string $connection, string $queue, string $job, int $runtimeMs): void
    {
        $this->decrementCounter('processing');
        $this->recordTimestamp('throughput');
        $this->pushRecentJob($connection, $queue, $job, 'processed', runtimeMs: $runtimeMs);
    }

    public function recordFailed(string $connection, string $queue, string $job, ?string $exception): void
    {
        $this->decrementCounter('processing');
        $this->incrementCounter('failed');
        $this->pushRecentJob($connection, $queue, $job, 'failed', exception: $exception);
    }

    public function heartbeat(
        string $workerId,
        string $hostname,
        int $pid,
        string $status,
        int $memoryKb,
        int $jobsProcessed,
        int $jobsFailed,
    ): void {
        $workers = $this->cache->get($this->key('workers'), []);

        $workers[$workerId] = [
            'worker_id' => $workerId,
            'hostname' => $hostname,
            'pid' => $pid,
            'status' => $status,
            'memory_kb' => $memoryKb,
            'jobs_processed' => $jobsProcessed,
            'jobs_failed' => $jobsFailed,
            'last_heartbeat' => now()->toISOString(),
        ];

        $this->cache->put($this->key('workers'), $workers, $this->ttl);
    }

    public function workerStopped(string $workerId): void
    {
        $workers = $this->cache->get($this->key('workers'), []);
        unset($workers[$workerId]);
        $this->cache->put($this->key('workers'), $workers, $this->ttl);
    }

    public function getSnapshot(): Snapshot
    {
        $offlineAfter = config('qwentry.heartbeat.offline_after', 30);

        $pending = $this->getCounter('pending');
        $processing = $this->getCounter('processing');
        $failed = $this->getCounter('failed');

        $throughputTimestamps = $this->cache->get($this->key('throughput'), []);
        $cutoff = now()->subSeconds(60)->getTimestamp();
        $throughputTimestamps = array_filter(
            $throughputTimestamps,
            fn (int $ts) => $ts >= $cutoff,
        );
        $this->cache->put($this->key('throughput'), array_values($throughputTimestamps), $this->ttl);
        $throughput = count($throughputTimestamps);

        $workers = $this->cache->get($this->key('workers'), []);
        $workers = array_map(fn (array $w) => [
            ...$w,
            'online' => isset($w['last_heartbeat'])
                && (now()->getTimestamp() - strtotime($w['last_heartbeat'])) < $offlineAfter,
        ], $workers);

        $recentJobs = $this->cache->get($this->key('recent_jobs'), []);

        return new Snapshot(
            pending: $pending,
            processing: $processing,
            failed: $failed,
            throughput: $throughput,
            workers: array_values($workers),
            recentJobs: $recentJobs,
        );
    }

    private function pushRecentJob(string $connection, string $queue, string $job, string $status, ?int $runtimeMs = null, ?string $exception = null): void
    {
        $jobs = $this->cache->get($this->key('recent_jobs'), []);

        $jobs[] = [
            'connection' => $connection,
            'queue' => $queue,
            'job' => $job,
            'status' => $status,
            'runtime_ms' => $runtimeMs,
            'exception' => $exception,
            'created_at' => now()->toISOString(),
        ];

        if (count($jobs) > 20) {
            $jobs = array_slice($jobs, -20);
        }

        $this->cache->put($this->key('recent_jobs'), $jobs, $this->ttl);
    }

    private function incrementCounter(string $key): void
    {
        $full = $this->key("counters:{$key}");
        $current = $this->cache->get($full, 0);
        $this->cache->put($full, $current + 1, $this->ttl);
    }

    private function decrementCounter(string $key): void
    {
        $full = $this->key("counters:{$key}");
        $current = $this->cache->get($full, 0);
        $this->cache->put($full, max(0, $current - 1), $this->ttl);
    }

    private function getCounter(string $key): int
    {
        return $this->cache->get($this->key("counters:{$key}"), 0);
    }

    private function recordTimestamp(string $key): void
    {
        $full = $this->key($key);
        $timestamps = $this->cache->get($full, []);
        $timestamps[] = now()->getTimestamp();

        if (count($timestamps) > 600) {
            $cutoff = now()->subSeconds(60)->getTimestamp();
            $timestamps = array_filter($timestamps, fn (int $ts) => $ts >= $cutoff);
        }

        $this->cache->put($full, array_values($timestamps), $this->ttl);
    }

    private function key(string $suffix): string
    {
        return "{$this->prefix}:qwentry:{$suffix}";
    }
}
