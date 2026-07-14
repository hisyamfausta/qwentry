<?php

namespace Qwentry\Qwentry\Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use Qwentry\Qwentry\Support\Contracts\Snapshot;

class SnapshotTest extends PHPUnitTestCase
{
    public function test_to_array_returns_all_keys(): void
    {
        $snapshot = new Snapshot(
            pending: 5,
            processing: 3,
            failed: 1,
            throughput: 42,
            workers: [],
            recentJobs: [],
        );

        $array = $snapshot->toArray();

        $this->assertArrayHasKey('pending', $array);
        $this->assertArrayHasKey('processing', $array);
        $this->assertArrayHasKey('failed', $array);
        $this->assertArrayHasKey('throughput', $array);
        $this->assertArrayHasKey('workers', $array);
        $this->assertArrayHasKey('recent_jobs', $array);
    }

    public function test_to_array_preserves_values(): void
    {
        $workers = [['worker_id' => 'host:1', 'online' => true]];
        $jobs = [['job' => 'App\\Jobs\\Foo', 'status' => 'processed']];

        $snapshot = new Snapshot(
            pending: 10,
            processing: 2,
            failed: 0,
            throughput: 99,
            workers: $workers,
            recentJobs: $jobs,
        );

        $array = $snapshot->toArray();

        $this->assertSame(10, $array['pending']);
        $this->assertSame(2, $array['processing']);
        $this->assertSame(0, $array['failed']);
        $this->assertSame(99, $array['throughput']);
        $this->assertSame($workers, $array['workers']);
        $this->assertSame($jobs, $array['recent_jobs']);
    }

    public function test_readonly_properties(): void
    {
        $snapshot = new Snapshot(
            pending: 1,
            processing: 0,
            failed: 0,
            throughput: 0,
            workers: [],
            recentJobs: [],
        );

        $this->assertSame(1, $snapshot->pending);
        $this->assertSame(0, $snapshot->processing);
        $this->assertSame(0, $snapshot->failed);
        $this->assertSame(0, $snapshot->throughput);
        $this->assertSame([], $snapshot->workers);
        $this->assertSame([], $snapshot->recentJobs);
    }
}
