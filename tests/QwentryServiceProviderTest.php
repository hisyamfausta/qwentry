<?php

namespace Qwentry\Qwentry\Tests;

use Illuminate\Support\Facades\Artisan;
use Qwentry\Qwentry\Support\CacheSnapshotStore;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;
use Qwentry\Qwentry\Support\DatabaseSnapshotStore;
use Qwentry\Qwentry\QwentryServiceProvider;

class QwentryServiceProviderTest extends TestCase
{
    public function test_config_is_merged_with_defaults(): void
    {
        $this->assertSame('database', config('qwentry.driver'));
        $this->assertSame(5, config('qwentry.heartbeat.interval'));
        $this->assertSame(30, config('qwentry.heartbeat.offline_after'));
        $this->assertSame(24, config('qwentry.retention_hours'));
    }

    public function test_snapshot_store_binding_returns_database_by_default(): void
    {
        config()->set('qwentry.driver', 'database');

        $store = app(SnapshotStore::class);

        $this->assertInstanceOf(DatabaseSnapshotStore::class, $store);
    }

    public function test_snapshot_store_binding_returns_cache_when_configured(): void
    {
        config()->set('qwentry.driver', 'cache');

        $store = app(SnapshotStore::class);

        $this->assertInstanceOf(CacheSnapshotStore::class, $store);
    }

    public function test_commands_are_registered(): void
    {
        $commands = Artisan::all();

        $this->assertArrayHasKey('qwentry:watch', $commands);
        $this->assertArrayHasKey('qwentry:status', $commands);
        $this->assertArrayHasKey('qwentry:prune', $commands);
    }

    private function runEnforceConfigBounds(): void
    {
        $provider = new QwentryServiceProvider($this->app);
        $ref = new \ReflectionMethod($provider, 'enforceConfigBounds');
        $ref->setAccessible(true);
        $ref->invoke($provider);
    }

    public function test_retention_hours_clamped_to_minimum(): void
    {
        config()->set('qwentry.retention_hours', 0);

        $this->runEnforceConfigBounds();

        $this->assertSame(1, config('qwentry.retention_hours'));
    }

    public function test_heartbeat_interval_clamped_to_minimum(): void
    {
        config()->set('qwentry.heartbeat.interval', -5);

        $this->runEnforceConfigBounds();

        $this->assertSame(1, config('qwentry.heartbeat.interval'));
    }

    public function test_heartbeat_offline_after_clamped_to_minimum(): void
    {
        config()->set('qwentry.heartbeat.offline_after', 0);

        $this->runEnforceConfigBounds();

        $this->assertSame(1, config('qwentry.heartbeat.offline_after'));
    }
}
