<?php

namespace Qwentry\Qwentry\Support\Contracts;

class Snapshot
{
    public function __construct(
        public readonly int $pending,
        public readonly int $processing,
        public readonly int $failed,
        public readonly int $throughput,
        public readonly array $workers,
        public readonly array $recentJobs,
    ) {}

    public function toArray(): array
    {
        return [
            'pending' => $this->pending,
            'processing' => $this->processing,
            'failed' => $this->failed,
            'throughput' => $this->throughput,
            'workers' => $this->workers,
            'recent_jobs' => $this->recentJobs,
        ];
    }
}
