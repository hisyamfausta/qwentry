<?php

namespace Qwentry\Qwentry\Tests;

use Carbon\Carbon;
use Qwentry\Qwentry\Models\WorkerHeartbeat;

class WorkerHeartbeatTest extends TestCase
{
    public function test_is_online_when_recent(): void
    {
        $worker = new WorkerHeartbeat([
            'last_heartbeat' => now()->subSeconds(5),
        ]);

        $this->assertTrue($worker->isOnline());
    }

    public function test_is_online_false_when_stale(): void
    {
        $worker = new WorkerHeartbeat([
            'last_heartbeat' => now()->subSeconds(60),
        ]);

        $this->assertFalse($worker->isOnline());
    }

    public function test_is_online_false_when_null(): void
    {
        $worker = new WorkerHeartbeat([
            'last_heartbeat' => null,
        ]);

        $this->assertFalse($worker->isOnline());
    }

    public function test_is_online_respects_custom_threshold(): void
    {
        $worker = new WorkerHeartbeat([
            'last_heartbeat' => now()->subSeconds(15),
        ]);

        $this->assertTrue($worker->isOnline(30));
        $this->assertFalse($worker->isOnline(10));
    }

    public function test_is_working(): void
    {
        $this->assertTrue((new WorkerHeartbeat(['status' => 'working']))->isWorking());
        $this->assertFalse((new WorkerHeartbeat(['status' => 'idle']))->isWorking());
    }

    public function test_is_idle(): void
    {
        $this->assertTrue((new WorkerHeartbeat(['status' => 'idle']))->isIdle());
        $this->assertFalse((new WorkerHeartbeat(['status' => 'working']))->isIdle());
    }
}
