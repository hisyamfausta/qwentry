<?php

namespace Qwentry\Qwentry\Console\Commands;

use Illuminate\Console\Command;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class StatusCommand extends Command
{
    protected $signature = 'qwentry:status
        {--json : Output as JSON}
        {--alert : Exit non-zero if any alert threshold is breached}';

    protected $description = 'One-shot snapshot of queue worker status';

    public function handle(SnapshotStore $store): int
    {
        $snapshot = $store->getSnapshot();

        if ($this->option('json')) {
            $this->output->writeln(json_encode($snapshot->toArray(), JSON_PRETTY_PRINT));
        } else {
            $this->renderText($snapshot);
        }

        if ($this->option('alert')) {
            return $this->evaluateAlerts($snapshot) ? self::FAILURE : self::SUCCESS;
        }

        return self::SUCCESS;
    }

    private function renderText($snapshot): void
    {
        $this->output->writeln('');
        $this->output->writeln('  <fg=gray;bold>QWENTRY STATUS</>');
        $this->output->writeln('');

        $this->output->writeln("  Pending:     <fg=yellow;bold>{$snapshot->pending}</>");
        $this->output->writeln("  Processing:  <fg=cyan;bold>{$snapshot->processing}</>");
        $this->output->writeln("  Failed:      <fg=red;bold>{$snapshot->failed}</>");
        $this->output->writeln("  Throughput:  <fg=green;bold>{$snapshot->throughput}</>/min");

        $online = count(array_filter($snapshot->workers, fn ($w) => $w['online']));
        $this->output->writeln("  Workers:     <fg=blue;bold>{$online}</> online / " . count($snapshot->workers) . " total");
        $this->output->writeln('');
    }

    private function evaluateAlerts($snapshot): bool
    {
        $maxPending = config('qwentry.alerts.max_pending');
        $maxFailed = config('qwentry.alerts.max_failed');
        $minWorkers = config('qwentry.alerts.min_workers');
        $breached = false;

        if ($maxPending !== null && $snapshot->pending > $maxPending) {
            $this->error("ALERT: Pending jobs ({$snapshot->pending}) exceeds max ({$maxPending})");
            $breached = true;
        }

        if ($maxFailed !== null && $snapshot->failed > $maxFailed) {
            $this->error("ALERT: Failed jobs ({$snapshot->failed}) exceeds max ({$maxFailed})");
            $breached = true;
        }

        $online = count(array_filter($snapshot->workers, fn ($w) => $w['online']));

        if ($minWorkers !== null && $online < $minWorkers) {
            $this->error("ALERT: Online workers ({$online}) below minimum ({$minWorkers})");
            $breached = true;
        }

        return $breached;
    }
}
