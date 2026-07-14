<?php

namespace Qwentry\Qwentry\Support\Contracts;

interface SnapshotStore
{
    public function recordQueued(string $connection, string $queue, string $job): void;

    public function recordProcessing(string $connection, string $queue, string $job): void;

    public function recordProcessed(string $connection, string $queue, string $job, int $runtimeMs): void;

    public function recordFailed(string $connection, string $queue, string $job, ?string $exception): void;

    public function heartbeat(
        string $workerId,
        string $hostname,
        int $pid,
        string $status,
        int $memoryKb,
        int $jobsProcessed,
        int $jobsFailed,
    ): void;

    public function workerStopped(string $workerId): void;

    public function getSnapshot(): Snapshot;
}
