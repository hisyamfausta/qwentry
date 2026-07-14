<?php

namespace Qwentry\Qwentry\UI\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

#[Layout('qwentry-ui::components.layouts.app')]
class Dashboard extends Component
{
    public int $pending = 0;

    public int $processing = 0;

    public int $failed = 0;

    public int $throughput = 0;

    public array $workers = [];

    public array $recentJobs = [];

    public int $pollInterval;

    public function mount(): void
    {
        $this->pollInterval = config('qwentry-ui.poll_interval_ms', 3000);
        $this->refresh();
    }

    public function refresh(): void
    {
        $snapshot = app(SnapshotStore::class)->getSnapshot();

        $this->pending = $snapshot->pending;
        $this->processing = $snapshot->processing;
        $this->failed = $snapshot->failed;
        $this->throughput = $snapshot->throughput;
        $this->workers = $snapshot->workers;
        $this->recentJobs = $snapshot->recentJobs;
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('qwentry-ui::livewire.dashboard');
    }
}
