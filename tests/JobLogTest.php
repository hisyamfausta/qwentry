<?php

namespace Qwentry\Qwentry\Tests;

use Qwentry\Qwentry\Models\JobLog;

class JobLogTest extends TestCase
{
    public function test_is_pending_returns_true_for_pending_status(): void
    {
        $log = new JobLog(['status' => 'pending']);
        $this->assertTrue($log->isPending());
    }

    public function test_is_pending_returns_false_for_other_status(): void
    {
        $log = new JobLog(['status' => 'processing']);
        $this->assertFalse($log->isPending());
    }

    public function test_is_processing(): void
    {
        $this->assertTrue((new JobLog(['status' => 'processing']))->isProcessing());
        $this->assertFalse((new JobLog(['status' => 'pending']))->isProcessing());
    }

    public function test_is_processed(): void
    {
        $this->assertTrue((new JobLog(['status' => 'processed']))->isProcessed());
        $this->assertFalse((new JobLog(['status' => 'failed']))->isProcessed());
    }

    public function test_is_failed(): void
    {
        $this->assertTrue((new JobLog(['status' => 'failed']))->isFailed());
        $this->assertFalse((new JobLog(['status' => 'processed']))->isFailed());
    }

    public function test_scope_pending_filters_correctly(): void
    {
        JobLog::create(['connection' => 'sync', 'queue' => 'default', 'job' => 'Foo', 'status' => 'pending']);
        JobLog::create(['connection' => 'sync', 'queue' => 'default', 'job' => 'Bar', 'status' => 'processing']);

        $pending = JobLog::pending()->count();
        $this->assertSame(1, $pending);
    }

    public function test_scope_processing_filters_correctly(): void
    {
        JobLog::create(['connection' => 'sync', 'queue' => 'default', 'job' => 'Foo', 'status' => 'processing']);
        JobLog::create(['connection' => 'sync', 'queue' => 'default', 'job' => 'Bar', 'status' => 'pending']);

        $this->assertSame(1, JobLog::processing()->count());
    }

    public function test_scope_failed_filters_correctly(): void
    {
        JobLog::create(['connection' => 'sync', 'queue' => 'default', 'job' => 'Foo', 'status' => 'failed']);
        JobLog::create(['connection' => 'sync', 'queue' => 'default', 'job' => 'Bar', 'status' => 'processed']);

        $this->assertSame(1, JobLog::failed()->count());
    }

    public function test_scope_recent_filters_by_completed_at(): void
    {
        JobLog::create([
            'connection' => 'sync', 'queue' => 'default', 'job' => 'Foo',
            'status' => 'processed', 'completed_at' => now()->subMinutes(30),
        ]);
        JobLog::create([
            'connection' => 'sync', 'queue' => 'default', 'job' => 'Bar',
            'status' => 'processed', 'completed_at' => now()->subMinutes(5),
        ]);

        $this->assertSame(2, JobLog::recent(60)->count());
        $this->assertSame(1, JobLog::recent(10)->count());
    }

    public function test_scope_recent_defaults_to_one_minute(): void
    {
        JobLog::create([
            'connection' => 'sync', 'queue' => 'default', 'job' => 'Foo',
            'status' => 'processed', 'completed_at' => now()->subSeconds(30),
        ]);

        $this->assertSame(1, JobLog::recent()->count());
    }
}
