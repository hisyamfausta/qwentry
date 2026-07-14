<?php

namespace Qwentry\Qwentry\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Qwentry\Qwentry\Models\JobLog;

class PruneCommand extends Command
{
    protected $signature = 'qwentry:prune
        {--hours= : Hours of retention to keep (default: from config)}';

    protected $description = 'Delete job log entries older than the retention window';

    public function handle(): int
    {
        $hours = $this->option('hours')
            ? (int) $this->option('hours')
            : config('qwentry.retention_hours', 24);

        $cutoff = now()->subHours($hours);

        $connection = config('qwentry.database.connection');

        $deleted = DB::connection($connection)
            ->table('qwentry_job_logs')
            ->where('created_at', '<', $cutoff)
            ->delete();

        $this->info("Pruned {$deleted} job log entries older than {$hours} hours.");

        return self::SUCCESS;
    }
}
