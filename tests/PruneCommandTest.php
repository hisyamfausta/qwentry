<?php

namespace Qwentry\Qwentry\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class PruneCommandTest extends TestCase
{
    public function test_prune_deletes_old_rows(): void
    {
        $store = app(SnapshotStore::class);
        $store->recordQueued('redis', 'default', 'Foo');
        $store->recordQueued('redis', 'default', 'Bar');

        DB::table('qwentry_job_logs')
            ->where('job', 'Foo')
            ->update(['created_at' => now()->subHours(25)]);

        Artisan::call('qwentry:prune');

        $output = Artisan::output();
        $this->assertStringContainsString('1', $output);
        $this->assertDatabaseCount('qwentry_job_logs', 1);
        $this->assertDatabaseHas('qwentry_job_logs', ['job' => 'Bar']);
    }

    public function test_prune_hours_override(): void
    {
        $store = app(SnapshotStore::class);
        $store->recordQueued('redis', 'default', 'Foo');
        $store->recordQueued('redis', 'default', 'Bar');

        DB::table('qwentry_job_logs')
            ->where('job', 'Foo')
            ->update(['created_at' => now()->subHours(3)]);

        Artisan::call('qwentry:prune', ['--hours' => 2]);

        $this->assertDatabaseCount('qwentry_job_logs', 1);
        $this->assertDatabaseHas('qwentry_job_logs', ['job' => 'Bar']);
    }

    public function test_prune_returns_success(): void
    {
        $exitCode = Artisan::call('qwentry:prune');

        $this->assertSame(0, $exitCode);
    }

    public function test_prune_output_contains_count(): void
    {
        Artisan::call('qwentry:prune');

        $output = Artisan::output();
        $this->assertStringContainsString('Pruned', $output);
        $this->assertStringContainsString('job log entries', $output);
    }
}
