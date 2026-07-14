<?php

namespace Qwentry\Qwentry\Tests;

use Illuminate\Support\Facades\DB;
use Qwentry\Qwentry\Support\DatabaseSnapshotStore;

class DatabaseSnapshotStoreTest extends TestCase
{
    private DatabaseSnapshotStore $store;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('qwentry.database.connection', null);
        config()->set('qwentry.retention_hours', 24);
        config()->set('qwentry.heartbeat.offline_after', 30);

        $this->store = new DatabaseSnapshotStore();
    }

    public function test_record_queued_inserts_pending_row(): void
    {
        $this->store->recordQueued('redis', 'default', 'App\\Jobs\\Foo');

        $this->assertDatabaseHas('qwentry_job_logs', [
            'connection' => 'redis',
            'queue' => 'default',
            'job' => 'App\\Jobs\\Foo',
            'status' => 'pending',
        ]);
    }

    public function test_record_processing_updates_existing_pending_row(): void
    {
        $this->store->recordQueued('redis', 'default', 'App\\Jobs\\Foo');
        $this->store->recordProcessing('redis', 'default', 'App\\Jobs\\Foo');

        $this->assertDatabaseHas('qwentry_job_logs', [
            'connection' => 'redis',
            'queue' => 'default',
            'job' => 'App\\Jobs\\Foo',
            'status' => 'processing',
        ]);

        $this->assertDatabaseCount('qwentry_job_logs', 1);
    }

    public function test_record_processing_inserts_when_no_pending_found(): void
    {
        $this->store->recordProcessing('redis', 'default', 'App\\Jobs\\Foo');

        $this->assertDatabaseHas('qwentry_job_logs', [
            'status' => 'processing',
            'job' => 'App\\Jobs\\Foo',
        ]);

        $this->assertDatabaseCount('qwentry_job_logs', 1);
    }

    public function test_record_processed_updates_existing_processing_row(): void
    {
        $this->store->recordQueued('redis', 'default', 'App\\Jobs\\Foo');
        $this->store->recordProcessing('redis', 'default', 'App\\Jobs\\Foo');
        $this->store->recordProcessed('redis', 'default', 'App\\Jobs\\Foo', 150);

        $this->assertDatabaseHas('qwentry_job_logs', [
            'connection' => 'redis',
            'queue' => 'default',
            'job' => 'App\\Jobs\\Foo',
            'status' => 'processed',
            'runtime_ms' => 150,
        ]);

        $this->assertDatabaseCount('qwentry_job_logs', 1);
    }

    public function test_record_processed_inserts_when_no_processing_found(): void
    {
        $this->store->recordProcessed('redis', 'default', 'App\\Jobs\\Foo', 200);

        $this->assertDatabaseHas('qwentry_job_logs', [
            'status' => 'processed',
            'runtime_ms' => 200,
        ]);
    }

    public function test_record_failed_updates_existing_processing_row(): void
    {
        $this->store->recordQueued('redis', 'default', 'App\\Jobs\\Foo');
        $this->store->recordProcessing('redis', 'default', 'App\\Jobs\\Foo');
        $this->store->recordFailed('redis', 'default', 'App\\Jobs\\Foo', 'Something broke');

        $this->assertDatabaseHas('qwentry_job_logs', [
            'connection' => 'redis',
            'queue' => 'default',
            'job' => 'App\\Jobs\\Foo',
            'status' => 'failed',
            'exception' => 'Something broke',
        ]);

        $this->assertDatabaseCount('qwentry_job_logs', 1);
    }

    public function test_record_failed_inserts_when_no_processing_found(): void
    {
        $this->store->recordFailed('redis', 'default', 'App\\Jobs\\Foo', 'Error');

        $this->assertDatabaseHas('qwentry_job_logs', [
            'status' => 'failed',
            'exception' => 'Error',
        ]);
    }

    public function test_heartbeat_creates_on_first_call(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 10240, 5, 0);

        $this->assertDatabaseHas('qwentry_worker_heartbeats', [
            'worker_id' => 'host:1',
            'hostname' => 'host',
            'pid' => 1234,
            'status' => 'idle',
            'memory_kb' => 10240,
            'jobs_processed' => 5,
            'jobs_failed' => 0,
        ]);
    }

    public function test_heartbeat_updates_on_second_call(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 10240, 5, 0);
        $this->store->heartbeat('host:1', 'host', 1234, 'working', 20480, 6, 0);

        $this->assertDatabaseHas('qwentry_worker_heartbeats', [
            'worker_id' => 'host:1',
            'status' => 'working',
            'memory_kb' => 20480,
            'jobs_processed' => 6,
        ]);

        $this->assertDatabaseCount('qwentry_worker_heartbeats', 1);
    }

    public function test_worker_stopped_deletes_row(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 10240, 5, 0);
        $this->store->workerStopped('host:1');

        $this->assertDatabaseMissing('qwentry_worker_heartbeats', [
            'worker_id' => 'host:1',
        ]);
    }

    public function test_get_snapshot_returns_correct_counts(): void
    {
        $this->store->recordQueued('redis', 'default', 'Foo');
        $this->store->recordQueued('redis', 'default', 'Bar');
        $this->store->recordProcessing('redis', 'default', 'Foo');
        $this->store->recordFailed('redis', 'default', 'Bar', 'Error');

        $snapshot = $this->store->getSnapshot();

        $this->assertSame(1, $snapshot->pending);
        $this->assertSame(1, $snapshot->processing);
        $this->assertSame(1, $snapshot->failed);
    }

    public function test_get_snapshot_throughput_counts_last_60_seconds(): void
    {
        $this->store->recordProcessed('redis', 'default', 'Foo', 100);
        $this->store->recordProcessed('redis', 'default', 'Bar', 200);

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(2, $snapshot->throughput);
    }

    public function test_get_snapshot_failed_respects_retention_hours(): void
    {
        DB::table('qwentry_job_logs')->insert([
            'connection' => 'redis',
            'queue' => 'default',
            'job' => 'App\\Jobs\\Old',
            'status' => 'failed',
            'exception' => 'old error',
            'created_at' => now()->subHours(25),
            'updated_at' => now()->subHours(25),
        ]);

        $this->store->recordFailed('redis', 'default', 'App\\Jobs\\New', 'new error');

        $snapshot = $this->store->getSnapshot();
        $this->assertSame(1, $snapshot->failed);
    }

    public function test_get_snapshot_worker_online_flag(): void
    {
        $this->store->heartbeat('host:1', 'host', 1234, 'idle', 1024, 0, 0);
        $this->store->heartbeat('host:2', 'host', 5678, 'idle', 1024, 0, 0);

        DB::table('qwentry_worker_heartbeats')
            ->where('worker_id', 'host:2')
            ->update(['last_heartbeat' => now()->subSeconds(60)]);

        $snapshot = $this->store->getSnapshot();

        $onlineWorker = collect($snapshot->workers)->firstWhere('worker_id', 'host:1');
        $offlineWorker = collect($snapshot->workers)->firstWhere('worker_id', 'host:2');

        $this->assertTrue($onlineWorker['online']);
        $this->assertFalse($offlineWorker['online']);
    }

    public function test_get_snapshot_returns_max_20_recent_jobs(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $this->store->recordQueued('redis', 'default', "App\\Jobs\\Job{$i}");
        }

        $snapshot = $this->store->getSnapshot();
        $this->assertCount(20, $snapshot->recentJobs);
    }
}
