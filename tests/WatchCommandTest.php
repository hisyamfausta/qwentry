<?php

namespace Qwentry\Qwentry\Tests;

use Illuminate\Support\Facades\Artisan;

class WatchCommandTest extends TestCase
{
    public function test_once_returns_success(): void
    {
        $exitCode = Artisan::call('qwentry:watch', ['--once' => true]);

        $this->assertSame(0, $exitCode);
    }

    public function test_output_contains_header(): void
    {
        Artisan::call('qwentry:watch', ['--once' => true]);

        $output = Artisan::output();
        $this->assertStringContainsString('QWENTRY', $output);
    }

    public function test_empty_workers_shows_fallback_message(): void
    {
        Artisan::call('qwentry:watch', ['--once' => true]);

        $output = Artisan::output();
        $this->assertStringContainsString('No workers detected yet', $output);
    }

    public function test_empty_jobs_shows_fallback_message(): void
    {
        Artisan::call('qwentry:watch', ['--once' => true]);

        $output = Artisan::output();
        $this->assertStringContainsString('No recent jobs', $output);
    }
}
