<?php

namespace Qwentry\Qwentry\Support;

use Qwentry\Qwentry\Models\JobLog;
use Qwentry\Qwentry\Models\WorkerHeartbeat;
use Qwentry\Qwentry\Support\Contracts\Snapshot;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class DatabaseSnapshotStore implements SnapshotStore
{
    public function recordQueued(string $connection, string $queue, string $job): void
    {
        JobLog::create([
            'connection' => $connection,
            'queue' => $queue,
            'job' => $job,
            'status' => 'pending',
        ]);
    }

    public function recordProcessing(string $connection, string $queue, string $job): void
    {
        $pending = JobLog::where('connection', $connection)
            ->where('queue', $queue)
            ->where('job', $job)
            ->where('status', 'pending')
            ->orderBy('id')
            ->first();

        if ($pending) {
            $pending->update([
                'status' => 'processing',
                'started_at' => now(),
            ]);
        } else {
            JobLog::create([
                'connection' => $connection,
                'queue' => $queue,
                'job' => $job,
                'status' => 'processing',
                'started_at' => now(),
            ]);
        }
    }

    public function recordProcessed(string $connection, string $queue, string $job, int $runtimeMs): void
    {
        $processing = JobLog::where('connection', $connection)
            ->where('queue', $queue)
            ->where('job', $job)
            ->where('status', 'processing')
            ->orderBy('id')
            ->first();

        if ($processing) {
            $processing->update([
                'status' => 'processed',
                'runtime_ms' => $runtimeMs,
                'completed_at' => now(),
            ]);
        } else {
            JobLog::create([
                'connection' => $connection,
                'queue' => $queue,
                'job' => $job,
                'status' => 'processed',
                'runtime_ms' => $runtimeMs,
                'completed_at' => now(),
            ]);
        }
    }

    public function recordFailed(string $connection, string $queue, string $job, ?string $exception): void
    {
        $processing = JobLog::where('connection', $connection)
            ->where('queue', $queue)
            ->where('job', $job)
            ->where('status', 'processing')
            ->orderBy('id')
            ->first();

        if ($processing) {
            $processing->update([
                'status' => 'failed',
                'exception' => $exception,
                'completed_at' => now(),
            ]);
        } else {
            JobLog::create([
                'connection' => $connection,
                'queue' => $queue,
                'job' => $job,
                'status' => 'failed',
                'exception' => $exception,
                'completed_at' => now(),
            ]);
        }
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
        WorkerHeartbeat::updateOrCreate(
            ['worker_id' => $workerId],
            [
                'hostname' => $hostname,
                'pid' => $pid,
                'status' => $status,
                'memory_kb' => $memoryKb,
                'jobs_processed' => $jobsProcessed,
                'jobs_failed' => $jobsFailed,
                'last_heartbeat' => now(),
            ]
        );
    }

    public function workerStopped(string $workerId): void
    {
        WorkerHeartbeat::where('worker_id', $workerId)->delete();
    }

    public function getSnapshot(): Snapshot
    {
        $offlineAfter = config('qwentry.heartbeat.offline_after', 30);
        $offlineThreshold = now()->subSeconds($offlineAfter);

        $pending = JobLog::where('status', 'pending')->count();
        $processing = JobLog::where('status', 'processing')->count();
        $failed = JobLog::where('status', 'failed')
            ->where('created_at', '>=', now()->subHours(config('qwentry.retention_hours', 24)))
            ->count();

        $throughput = JobLog::where('status', 'processed')
            ->where('completed_at', '>=', now()->subSeconds(60))
            ->count();

        $workers = WorkerHeartbeat::all()
            ->map(fn (WorkerHeartbeat $w) => [
                'worker_id' => $w->worker_id,
                'hostname' => $w->hostname,
                'pid' => $w->pid,
                'status' => $w->status,
                'memory_kb' => $w->memory_kb,
                'jobs_processed' => $w->jobs_processed,
                'jobs_failed' => $w->jobs_failed,
                'online' => $w->last_heartbeat && $w->last_heartbeat->gte($offlineThreshold),
                'last_heartbeat' => $w->last_heartbeat?->toISOString(),
            ])
            ->toArray();

        $recentJobs = JobLog::orderByDesc('id')
            ->limit(20)
            ->get()
            ->map(fn (JobLog $j) => [
                'id' => $j->id,
                'connection' => $j->connection,
                'queue' => $j->queue,
                'job' => $j->job,
                'status' => $j->status,
                'runtime_ms' => $j->runtime_ms,
                'exception' => $j->exception,
                'started_at' => $j->started_at?->toISOString(),
                'completed_at' => $j->completed_at?->toISOString(),
                'created_at' => $j->created_at?->toISOString(),
            ])
            ->toArray();

        return new Snapshot(
            pending: $pending,
            processing: $processing,
            failed: $failed,
            throughput: $throughput,
            workers: $workers,
            recentJobs: $recentJobs,
        );
    }
}
