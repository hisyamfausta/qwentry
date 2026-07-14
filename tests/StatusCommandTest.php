<?php

namespace Qwentry\Qwentry\Tests;

use Illuminate\Support\Facades\Artisan;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class StatusCommandTest extends TestCase
{
    public function test_json_output_is_valid_json(): void
    {
        Artisan::call('qwentry:status', ['--json' => true]);

        $decoded = json_decode(Artisan::output(), true);
        $this->assertIsArray($decoded);
        $this->assertArrayHasKey('pending', $decoded);
        $this->assertArrayHasKey('processing', $decoded);
        $this->assertArrayHasKey('failed', $decoded);
        $this->assertArrayHasKey('throughput', $decoded);
        $this->assertArrayHasKey('workers', $decoded);
        $this->assertArrayHasKey('recent_jobs', $decoded);
    }

    public function test_text_output_contains_metric_labels(): void
    {
        Artisan::call('qwentry:status');

        $output = Artisan::output();
        $this->assertStringContainsString('Pending', $output);
        $this->assertStringContainsString('Processing', $output);
        $this->assertStringContainsString('Failed', $output);
        $this->assertStringContainsString('Throughput', $output);
        $this->assertStringContainsString('Workers', $output);
    }

    public function test_alert_returns_success_when_within_thresholds(): void
    {
        config()->set('qwentry.alerts.max_pending', 100);
        config()->set('qwentry.alerts.max_failed', 100);
        config()->set('qwentry.alerts.min_workers', 0);

        $exitCode = Artisan::call('qwentry:status', ['--alert' => true]);

        $this->assertSame(0, $exitCode);
    }

    public function test_alert_returns_failure_when_max_pending_breached(): void
    {
        $store = app(SnapshotStore::class);
        for ($i = 0; $i < 5; $i++) {
            $store->recordQueued('redis', 'default', 'Foo');
        }

        config()->set('qwentry.alerts.max_pending', 3);

        $exitCode = Artisan::call('qwentry:status', ['--alert' => true]);

        $this->assertSame(1, $exitCode);
    }

    public function test_alert_returns_failure_when_min_workers_breached(): void
    {
        config()->set('qwentry.alerts.min_workers', 1);
        config()->set('qwentry.alerts.max_pending', null);
        config()->set('qwentry.alerts.max_failed', null);

        $exitCode = Artisan::call('qwentry:status', ['--alert' => true]);

        $this->assertSame(1, $exitCode);
    }
}
