<?php

namespace Qwentry\Qwentry\Tests\UI;

use Illuminate\Support\Facades\Route;

class DashboardTest extends TestCase
{
    public function test_dashboard_route_returns_ok(): void
    {
        $response = $this->get('/qwentry');

        $response->assertStatus(200);
    }

    public function test_dashboard_displays_stat_labels(): void
    {
        $response = $this->get('/qwentry');

        $response->assertSee('Pending');
        $response->assertSee('Processing');
        $response->assertSee('Failed');
        $response->assertSee('Throughput');
        $response->assertSee('Workers');
        $response->assertSee('Recent Jobs');
    }

    public function test_dashboard_route_is_named(): void
    {
        $this->assertTrue(Route::has('qwentry.dashboard'));
    }

    public function test_dashboard_with_empty_snapshot(): void
    {
        $response = $this->get('/qwentry');

        $response->assertSee('No workers detected yet.');
        $response->assertSee('No jobs recorded yet.');
    }

    public function test_dashboard_renders_livewire_component(): void
    {
        $response = $this->get('/qwentry');

        $response->assertSeeLivewire(\Qwentry\Qwentry\UI\Livewire\Dashboard::class);
    }
}
