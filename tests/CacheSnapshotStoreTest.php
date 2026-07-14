<?php

namespace Qwentry\Qwentry\Tests;

use Illuminate\Support\Facades\Cache;
use Qwentry\Qwentry\Support\CacheSnapshotStore;

class CacheSnapshotStoreTest extends TestCase
{
    private CacheSnapshotStore $store;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('qwentry.cache.store', null);
        config()->set('qwentry.cache.ttl', 3600);
        config()->set('qwentry.heartbeat.offline_after', 30);

        Cache::flush();

        $this->store = new CacheSnapshotStore();
    }

    public function test_record_queued_increments_pending(): void
    {
        $this->store->recordQueued('redis', 'default', 'Foo');

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(1, $snapshot->pending);
    }

    public function test_record_processing_adjusts_counters(): void
    {
        $this->store->recordQueued('redis', 'default', 'Foo');
        $this->store->recordProcessing('redis', 'default', 'Foo');

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(0, $snapshot->pending);
        $this->assertSame(1, $snapshot->processing);
    }

    public function test_record_processed_adjusts_counters_and_records_timestamp(): void
    {
        $this->store->recordQueued('redis', 'default', 'Foo');
        $this->store->recordProcessing('redis', 'default', 'Foo');
        $this->store->recordProcessed('redis', 'default', 'Foo', 100);

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(0, $snapshot->processing);
        $this->assertSame(1, $snapshot->throughput);
    }

    public function test_record_failed_adjusts_counters(): void
    {
        $this->store->recordQueued('redis', 'default', 'Foo');
        $this->store->recordProcessing('redis', 'default', 'Foo');
        $this->store->recordFailed('redis', 'default', 'Foo', 'Error');

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(0, $snapshot->processing);
        $this->assertSame(1, $snapshot->failed);
    }

    public function test_decrement_never_goes_below_zero(): void
    {
        $this->store->recordProcessing('redis', 'default', 'Foo');

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(0, $snapshot->pending);
    }

    public function test_heartbeat_creates_worker(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 1024, 5, 0);

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(1, $snapshot->workers);
        $this->assertSame('host:1', $snapshot->workers[0]['worker_id']);
    }

    public function test_heartbeat_updates_existing_worker(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 1024, 5, 0);
        $this->store->heartbeat('host:1', 'host', 1234, 'working', 2048, 6, 0);

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(1, $snapshot->workers);
        $this->assertSame('working', $snapshot->workers[0]['status']);
        $this->assertSame(6, $snapshot->workers[0]['jobs_processed']);
    }

    public function test_worker_stopped_removes_worker(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 1024, 5, 0);
        $this->store->workerStopped('host:1');

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(0, $snapshot->workers);
    }

    public function test_get_snapshot_filters_throughput_to_last_60_seconds(): void
    {
        $this->store->recordProcessed('redis', 'default', 'Foo', 100);

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(1, $snapshot->throughput);
    }

    public function test_get_snapshot_worker_online_flag(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 1024, 0, 0);

        $snapshot = $this->store->getSnapshot();
        $this->assertTrue($snapshot->workers[0]['online']);
    }

    public function test_recent_jobs_tracked_after_record_queued(): void
    {
        $this->store->recordQueued('redis', 'default', 'App\\Jobs\\Foo');

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(1, $snapshot->recentJobs);
        $this->assertSame('pending', $snapshot->recentJobs[0]['status']);
        $this->assertSame('App\\Jobs\\Foo', $snapshot->recentJobs[0]['job']);
    }

    public function test_recent_jobs_tracked_after_record_processed(): void
    {
        $this->store->recordProcessed('redis', 'default', 'App\\Jobs\\Foo', 150);

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(1, $snapshot->recentJobs);
        $this->assertSame('processed', $snapshot->recentJobs[0]['status']);
        $this->assertSame(150, $snapshot->recentJobs[0]['runtime_ms']);
    }

    public function test_recent_jobs_tracked_after_record_failed(): void
    {
        $this->store->recordFailed('redis', 'default', 'App\\Jobs\\Foo', 'Error');

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(1, $snapshot->recentJobs);
        $this->assertSame('failed', $snapshot->recentJobs[0]['status']);
        $this->assertSame('Error', $snapshot->recentJobs[0]['exception']);
    }

    public function test_recent_jobs_capped_at_20(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->store->recordQueued('redis', 'default', "Job{$i}");
        }

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(20, $snapshot->recentJobs);
    }
}
