<?php

namespace Qwentry\Qwentry\Listeners;

use Illuminate\Events\Dispatcher;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Queue\Events\WorkerStopping;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class QueueEventSubscriber
{
    private SnapshotStore $store;

    private array $lastHeartbeats = [];

    private int $jobsProcessed = 0;

    private int $jobsFailed = 0;

    public function __construct(SnapshotStore $store)
    {
        $this->store = $store;
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(JobQueued::class, [$this, 'handleJobQueued']);
        $events->listen(JobProcessing::class, [$this, 'handleJobProcessing']);
        $events->listen(JobProcessed::class, [$this, 'handleJobProcessed']);
        $events->listen(JobFailed::class, [$this, 'handleJobFailed']);
        $events->listen(WorkerStopping::class, [$this, 'handleWorkerStopping']);
    }

    public function handleJobQueued(JobQueued $event): void
    {
        $connection = $event->connectionName ?? config('queue.default');
        $queue = $event->queue ?? $this->resolveQueueFromJob($event->job);
        $job = $this->resolveJobClass($event->job);

        if (! $this->shouldTrack($connection, $queue)) {
            return;
        }

        $this->store->recordQueued($connection, $queue, $job);
    }

    public function handleJobProcessing(JobProcessing $event): void
    {
        $connection = $event->connectionName;
        $queue = $event->job->getQueue();
        $job = $event->job->resolveName();

        if (! $this->shouldTrack($connection, $queue)) {
            return;
        }

        $this->store->recordProcessing($connection, $queue, $job);
        $this->sendHeartbeat('working');
    }

    public function handleJobProcessed(JobProcessed $event): void
    {
        $connection = $event->connectionName;
        $queue = $event->job->getQueue();
        $job = $event->job->resolveName();

        if (! $this->shouldTrack($connection, $queue)) {
            return;
        }

        $runtimeMs = (int) (($event->runtime ?? 0) * 1000);

        $this->store->recordProcessed($connection, $queue, $job, $runtimeMs);
        $this->jobsProcessed++;
        $this->sendHeartbeat('idle');
    }

    public function handleJobFailed(JobFailed $event): void
    {
        $connection = $event->connectionName;
        $queue = $event->job->getQueue();
        $job = $event->job->resolveName();

        if (! $this->shouldTrack($connection, $queue)) {
            return;
        }

        $this->store->recordFailed(
            connection: $connection,
            queue: $queue,
            job: $job,
            exception: $this->sanitizeException($event->exception),
        );

        $this->jobsFailed++;
        $this->sendHeartbeat('idle');
    }

    public function handleWorkerStopping(WorkerStopping $event): void
    {
        $workerId = $this->resolveWorkerId();
        $this->store->workerStopped($workerId);
    }

    public function sendHeartbeat(string $status): void
    {
        $workerId = $this->resolveWorkerId();
        $interval = config('qwentry.heartbeat.interval', 5);

        $now = microtime(true);

        if (
            $status === 'idle'
            && isset($this->lastHeartbeats[$workerId])
            && ($now - $this->lastHeartbeats[$workerId]) < $interval
        ) {
            return;
        }

        $this->lastHeartbeats[$workerId] = $now;

        $this->store->heartbeat(
            workerId: $workerId,
            hostname: gethostname() ?: 'unknown',
            pid: getmypid(),
            status: $status,
            memoryKb: (int) (memory_get_usage(true) / 1024),
            jobsProcessed: $this->jobsProcessed,
            jobsFailed: $this->jobsFailed,
        );
    }

    private function shouldTrack(?string $connection, ?string $queue): bool
    {
        $watchConnections = config('qwentry.watch.connections', []);
        $watchQueues = config('qwentry.watch.queues', []);

        if (! empty($watchConnections) && ! in_array($connection, $watchConnections, true)) {
            return false;
        }

        if (! empty($watchQueues) && ! in_array($queue, $watchQueues, true)) {
            return false;
        }

        return true;
    }

    private function resolveWorkerId(): string
    {
        $hostname = gethostname() ?: 'unknown';
        $pid = getmypid();

        return "{$hostname}:{$pid}";
    }

    private function resolveQueueFromJob(mixed $job): string
    {
        if (is_object($job) && method_exists($job, 'getQueue')) {
            return $job->getQueue();
        }

        if (is_string($job) && class_exists($job)) {
            try {
                return (new $job)->getQueue();
            } catch (\Throwable) {
                return 'default';
            }
        }

        return 'default';
    }

    private function sanitizeException(?\Throwable $e): ?string
    {
        if (! $e) {
            return null;
        }

        $msg = strtok($e->getMessage(), "\n");

        return preg_replace(
            '/(?i)(password|secret|token|api[_-]?key|access[_-]?token)["\s:=]+[^\s]+/',
            '$1=***REDACTED***',
            $msg,
        );
    }

    private function resolveJobClass(mixed $job): string
    {
        if (is_object($job)) {
            return get_class($job);
        }

        if (is_string($job)) {
            return $job;
        }

        return 'unknown';
    }
}
