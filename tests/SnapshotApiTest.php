<?php

namespace Qwentry\Qwentry\Tests;

use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class SnapshotApiTest extends TestCase
{
    public function test_snapshot_endpoint_returns_json(): void
    {
        $response = $this->getJson('/qwentry/snapshot');

        $response->assertOk();
        $response->assertJsonStructure([
            'pending',
            'processing',
            'failed',
            'throughput',
            'workers',
            'recent_jobs',
        ]);
    }

    public function test_snapshot_endpoint_returns_current_data(): void
    {
        $store = app(SnapshotStore::class);
        $store->recordQueued('redis', 'default', 'App\\Jobs\\TestJob');

        $response = $this->getJson('/qwentry/snapshot');

        $response->assertOk();
        $response->assertJsonPath('pending', 1);
    }

    public function test_snapshot_endpoint_respects_middleware_config(): void
    {
        config()->set('qwentry.api.middleware', []);

        $response = $this->getJson('/qwentry/snapshot');

        $response->assertOk();
    }

    public function test_snapshot_route_is_named(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('qwentry.snapshot'));
    }
}
