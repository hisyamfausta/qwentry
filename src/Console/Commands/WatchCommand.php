<?php

namespace Qwentry\Qwentry\Console\Commands;

use Illuminate\Console\Command;
use Qwentry\Qwentry\Support\Contracts\SnapshotStore;

class WatchCommand extends Command
{
    protected $signature = 'qwentry:watch
        {--interval= : Seconds between refreshes (default: 2)}
        {--once : Render a single frame and exit}';

    protected $description = 'Live, auto-refreshing terminal dashboard for queue workers';

    public function handle(SnapshotStore $store): int
    {
        $interval = (int) ($this->option('interval') ?? 2);
        $once = $this->option('once');

        if ($once) {
            $this->renderFrame($store);

            return self::SUCCESS;
        }

        while (true) {
            $this->renderFrame($store);

            sleep($interval);
        }
    }

    private function renderFrame(SnapshotStore $store): void
    {
        $snapshot = $store->getSnapshot();

        $this->output->write("\033[H\033[J");

        $this->renderHeader();
        $this->renderStats($snapshot);
        $this->renderWorkers($snapshot->workers);
        $this->renderRecentJobs($snapshot->recentJobs);
    }

    private function renderHeader(): void
    {
        $this->output->writeln('');
        $this->output->writeln('  <bg=black;fg=yellow;bold> QWENTRY </> <fg=yellow;bold>LIVE</> <fg=gray>queue monitor</>');
        $this->output->writeln('');
    }

    private function renderStats($snapshot): void
    {
        $pending = $snapshot->pending;
        $processing = $snapshot->processing;
        $failed = $snapshot->failed;
        $throughput = $snapshot->throughput;
        $workersOnline = count(array_filter($snapshot->workers, fn ($w) => $w['online']));

        $this->output->writeln("  <fg=gray>Pending</>    <fg=yellow;bold>{$pending}</>   <fg=gray>Processing</> <fg=cyan;bold>{$processing}</>   <fg=gray>Failed</> <fg=red;bold>{$failed}</>   <fg=gray>Throughput</> <fg=green;bold>{$throughput}</>/min   <fg=gray>Workers</> <fg=blue;bold>{$workersOnline}</>");
        $this->output->writeln('');
    }

    private function renderWorkers(array $workers): void
    {
        if (empty($workers)) {
            $this->output->writeln('  <fg=gray>No workers detected yet.</>');
            $this->output->writeln('');

            return;
        }

        $this->output->writeln('  <fg=gray;bold>WORKERS</>');
        $this->output->writeln('  <fg=gray>' . str_repeat('─', 80) . '</>');

        $header = sprintf('  %-6s  %-20s  %-8s  %-10s  %-12s  %-10s  %-10s',
            'STATUS', 'WORKER', 'PID', 'MEMORY', 'PROCESSED', 'FAILED', 'QUEUE',
        );
        $this->output->writeln("<fg=gray>{$header}</>");

        foreach ($workers as $w) {
            $dot = $w['online'] ? '<fg=green;bold>●</>' : '<fg=red;bold>●</>';
            $statusLabel = $w['online']
                ? ($w['status'] === 'working' ? '<fg=yellow>working</>' : '<fg=green>idle</>')
                : '<fg=red>offline</>';
            $memory = $this->formatBytes($w['memory_kb'] * 1024);

            $row = sprintf('%-6s  %-20s  %-8s  %-10s  %-12s  %-10s  %-10s',
                strip_tags($statusLabel),
                substr($w['worker_id'], 0, 20),
                $w['pid'],
                $memory,
                $w['jobs_processed'],
                $w['jobs_failed'],
                $w['queue'] ?? 'default',
            );

            $this->output->writeln("  {$dot} {$statusLabel}  <fg=white>{$row}</>");
        }

        $this->output->writeln('');
    }

    private function renderRecentJobs(array $jobs): void
    {
        if (empty($jobs)) {
            $this->output->writeln('  <fg=gray>No recent jobs.</>');
            $this->output->writeln('');

            return;
        }

        $this->output->writeln('  <fg=gray;bold>RECENT JOBS</>');
        $this->output->writeln('  <fg=gray>' . str_repeat('─', 80) . '</>');

        $header = sprintf('  %-10s  %-15s  %-15s  %-30s  %-10s',
            'STATUS', 'CONNECTION', 'QUEUE', 'JOB', 'RUNTIME',
        );
        $this->output->writeln("<fg=gray>{$header}</>");

        foreach (array_slice($jobs, 0, 15) as $j) {
            $statusPill = match ($j['status']) {
                'pending' => '<bg=yellow;fg=black>PENDING</>',
                'processing' => '<bg=cyan;fg=black>PROCESSING</>',
                'processed' => '<bg=green;fg=black>PROCESSED</>',
                'failed' => '<bg=red;fg=white>FAILED</>',
                default => $j['status'],
            };

            $runtime = $j['runtime_ms'] !== null ? "{$j['runtime_ms']}ms" : '—';
            $jobShort = class_basename($j['job']);

            $this->output->writeln("  {$statusPill}  <fg=white>{$j['connection']}</>  <fg=white>{$j['queue']}</>  <fg=white>{$jobShort}</>  <fg=gray>{$runtime}</>");
        }

        $this->output->writeln('');
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $size = (float) $bytes;

        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return number_format($size, $i > 0 ? 1 : 0) . $units[$i];
    }
}
