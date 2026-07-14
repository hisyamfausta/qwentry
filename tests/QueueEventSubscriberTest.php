<?php

namespace Qwentry\Qwentry\Tests;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Events\Dispatcher;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Queue\Events\WorkerStopping;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Qwentry\Qwentry\Listeners\QueueEventSubscriber;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class QueueEventSubscriberTest extends TestCase
{
    use MockeryPHPUnitIntegration;
    private SnapshotStore $store;
    private QueueEventSubscriber $subscriber;
    private Dispatcher $events;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Mockery::mock(SnapshotStore::class);
        $this->subscriber = new QueueEventSubscriber($this->store);
        $this->events = new Dispatcher();

        config()->set('queue.default', 'sync');
        config()->set('qwentry.watch.connections', []);
        config()->set('qwentry.watch.queues', []);
        config()->set('qwentry.heartbeat.interval', 5);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_subscribe_registers_all_five_listeners(): void
    {
        $this->subscriber->subscribe($this->events);

        $this->assertNotEmpty($this->events->getListeners(JobQueued::class));
        $this->assertNotEmpty($this->events->getListeners(JobProcessing::class));
        $this->assertNotEmpty($this->events->getListeners(JobProcessed::class));
        $this->assertNotEmpty($this->events->getListeners(JobFailed::class));
        $this->assertNotEmpty($this->events->getListeners(WorkerStopping::class));
    }

    public function test_handle_job_queued_resolves_connection_from_event(): void
    {
        $this->store->shouldReceive('recordQueued')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo');

        $event = new JobQueued('redis', 'default', 1, 'App\\Jobs\\Foo', '{}', null);

        $this->subscriber->handleJobQueued($event);
    }

    public function test_handle_job_queued_falls_back_to_default_connection(): void
    {
        config()->set('queue.default', 'sync');

        $this->store->shouldReceive('recordQueued')
            ->once()
            ->with('sync', 'default', 'App\\Jobs\\Foo');

        $event = new JobQueued(null, 'default', 1, 'App\\Jobs\\Foo', '{}', null);

        $this->subscriber->handleJobQueued($event);
    }

    public function test_handle_job_processing_calls_record_and_heartbeat(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');

        $this->store->shouldReceive('recordProcessing')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo');

        $this->store->shouldReceive('heartbeat')->once();

        $event = new JobProcessing('redis', $job);

        $this->subscriber->handleJobProcessing($event);
    }

    public function test_handle_job_processed_converts_runtime_to_milliseconds(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');

        $this->store->shouldReceive('recordProcessed')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo', 1500);

        $this->store->shouldReceive('heartbeat')->once();

        $event = new JobProcessed('redis', $job);
        $event->runtime = 1.5;

        $this->subscriber->handleJobProcessed($event);
    }

    public function test_handle_job_failed_extracts_exception_message(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');
        $exception = new \RuntimeException('Something broke');

        $this->store->shouldReceive('recordFailed')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo', 'Something broke');

        $this->store->shouldReceive('heartbeat')->once();

        $event = new JobFailed('redis', $job, $exception);

        $this->subscriber->handleJobFailed($event);
    }

    public function test_handle_job_failed_sanitizes_exception_message(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');
        $exception = new \RuntimeException('Connection refused: password=secret123 api_key=abc123');

        $this->store->shouldReceive('recordFailed')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo', 'Connection refused: password=***REDACTED*** api_key=***REDACTED***');

        $this->store->shouldReceive('heartbeat')->once();

        $event = new JobFailed('redis', $job, $exception);

        $this->subscriber->handleJobFailed($event);
    }

    public function test_handle_job_failed_strips_stack_trace(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');
        $exception = new \RuntimeException("Error on line 42\nStack trace:\n#0 something.php(15)");

        $this->store->shouldReceive('recordFailed')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo', 'Error on line 42');

        $this->store->shouldReceive('heartbeat')->once();

        $event = new JobFailed('redis', $job, $exception);

        $this->subscriber->handleJobFailed($event);
    }

    public function test_handle_job_failed_handles_null_exception(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');

        $this->store->shouldReceive('recordFailed')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo', null);

        $this->store->shouldReceive('heartbeat')->once();

        $event = new JobFailed('redis', $job, null);

        $this->subscriber->handleJobFailed($event);
    }

    public function test_handle_worker_stopped_calls_worker_stopped(): void
    {
        $hostname = gethostname() ?: 'unknown';
        $pid = getmypid();

        $this->store->shouldReceive('workerStopped')
            ->once()
            ->with("{$hostname}:{$pid}");

        $this->subscriber->handleWorkerStopping(new WorkerStopping());
    }

    public function test_should_track_filters_by_connection(): void
    {
        config()->set('qwentry.watch.connections', ['redis']);

        $this->store->shouldReceive('recordQueued')->never();

        $event = new JobQueued('database', 'default', 1, 'App\\Jobs\\Foo', '{}', null);

        $this->subscriber->handleJobQueued($event);
    }

    public function test_should_track_filters_by_queue(): void
    {
        config()->set('qwentry.watch.queues', ['emails']);

        $this->store->shouldReceive('recordQueued')->never();

        $event = new JobQueued('redis', 'default', 1, 'App\\Jobs\\Foo', '{}', null);

        $this->subscriber->handleJobQueued($event);
    }

    public function test_should_track_allows_all_when_lists_empty(): void
    {
        config()->set('qwentry.watch.connections', []);
        config()->set('qwentry.watch.queues', []);

        $this->store->shouldReceive('recordQueued')
            ->once()
            ->with('redis', 'default', 'App\\Jobs\\Foo');

        $event = new JobQueued('redis', 'default', 1, 'App\\Jobs\\Foo', '{}', null);

        $this->subscriber->handleJobQueued($event);
    }

    public function test_heartbeat_throttles_idle_within_interval(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');

        $this->store->shouldReceive('recordProcessing')->once();
        $this->store->shouldReceive('recordProcessed')->times(2);
        $this->store->shouldReceive('heartbeat')->once();

        $this->subscriber->handleJobProcessing(new JobProcessing('redis', $job));

        $event1 = new JobProcessed('redis', $job);
        $event1->runtime = 0.1;
        $this->subscriber->handleJobProcessed($event1);

        $event2 = new JobProcessed('redis', $job);
        $event2->runtime = 0.1;
        $this->subscriber->handleJobProcessed($event2);
    }

    public function test_heartbeat_never_throttles_working(): void
    {
        $job = $this->createMockQueueJob('App\\Jobs\\Foo', 'default');

        $this->store->shouldReceive('recordProcessing')->times(2);
        $this->store->shouldReceive('heartbeat')->times(2);

        $this->subscriber->handleJobProcessing(new JobProcessing('redis', $job));
        $this->subscriber->handleJobProcessing(new JobProcessing('redis', $job));
    }

    private function createMockQueueJob(string $class, string $queue): ShouldQueue
    {
        $job = Mockery::mock(ShouldQueue::class);
        $job->shouldReceive('getQueue')->andReturn($queue);
        $job->shouldReceive('resolveName')->andReturn($class);

        return $job;
    }
}
