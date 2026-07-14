<div class="qwentry-container" wire:poll.{{ $pollInterval }}ms="refresh">

    {{-- Header --}}
    <header class="qwentry-header">
        <div class="qwentry-header-left">
            <span class="qwentry-wordmark">QWENTRY</span>
            <svg class="qwentry-pulse" viewBox="0 0 60 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M0 10 L12 10 L16 2 L20 18 L24 6 L28 14 L32 10 L60 10" stroke="#FFB020" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="qwentry-pulse-path"/>
            </svg>
            <span class="qwentry-live-badge">LIVE</span>
        </div>
        <div class="qwentry-header-right">
            <span class="qwentry-muted-text">Driver: {{ strtoupper(config('qwentry.driver', 'database')) }}</span>
        </div>
    </header>

    {{-- Stat Cards --}}
    <div class="qwentry-stats-grid">
        <div class="qwentry-card">
            <div class="qwentry-card-label">Pending</div>
            <div class="qwentry-card-value qwentry-text-accent">{{ number_format($pending) }}</div>
        </div>
        <div class="qwentry-card">
            <div class="qwentry-card-label">Processing</div>
            <div class="qwentry-card-value qwentry-text-blue">{{ number_format($processing) }}</div>
        </div>
        <div class="qwentry-card">
            <div class="qwentry-card-label">Failed</div>
            <div class="qwentry-card-value qwentry-text-red">{{ number_format($failed) }}</div>
        </div>
        <div class="qwentry-card">
            <div class="qwentry-card-label">Throughput</div>
            <div class="qwentry-card-value qwentry-text-emerald">{{ number_format($throughput) }}<span class="qwentry-card-unit">/min</span></div>
        </div>
    </div>

    {{-- Workers --}}
    <div class="qwentry-section">
        <h2 class="qwentry-section-title">Workers</h2>
        @if (empty($workers))
            <div class="qwentry-empty">No workers detected yet.</div>
        @else
            <div class="qwentry-table-wrap">
                <table class="qwentry-table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Hostname</th>
                            <th>PID</th>
                            <th>Memory</th>
                            <th>Processed</th>
                            <th>Failed</th>
                            <th>Last Seen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($workers as $worker)
                            <tr>
                                <td>
                                    <span class="qwentry-dot {{ $worker['online'] ? 'qwentry-dot-green' : 'qwentry-dot-red' }}"></span>
                                    {{ $worker['online'] ? 'Online' : 'Offline' }}
                                </td>
                                <td class="qwentry-font-mono">{{ $worker['hostname'] }}</td>
                                <td class="qwentry-font-mono">{{ $worker['pid'] }}</td>
                                <td class="qwentry-font-mono">{{ number_format($worker['memory_kb']) }} KB</td>
                                <td class="qwentry-font-mono">{{ number_format($worker['jobs_processed']) }}</td>
                                <td class="qwentry-font-mono">{{ number_format($worker['jobs_failed']) }}</td>
                                <td class="qwentry-muted-text">{{ $worker['last_heartbeat'] ? \Carbon\Carbon::parse($worker['last_heartbeat'])->diffForHumans() : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Recent Jobs --}}
    <div class="qwentry-section">
        <h2 class="qwentry-section-title">Recent Jobs</h2>
        @if (empty($recentJobs))
            <div class="qwentry-empty">No jobs recorded yet.</div>
        @else
            <div class="qwentry-table-wrap">
                <table class="qwentry-table">
                    <thead>
                        <tr>
                            <th>Job</th>
                            <th>Queue</th>
                            <th>Status</th>
                            <th>Runtime</th>
                            <th>Exception</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentJobs as $job)
                            <tr>
                                <td class="qwentry-font-mono">{{ class_basename($job['job'] ?? 'Unknown') }}</td>
                                <td class="qwentry-font-mono">{{ $job['queue'] ?? '—' }}</td>
                                <td>
                                    <span class="qwentry-pill qwentry-pill-{{ $job['status'] }}">{{ $job['status'] }}</span>
                                </td>
                                <td class="qwentry-font-mono">{{ $job['runtime_ms'] !== null ? number_format($job['runtime_ms']) . ' ms' : '—' }}</td>
                                <td class="qwentry-muted-text qwentry-exception-cell" title="{{ $job['exception'] ?? '' }}">{{ Str::limit($job['exception'] ?? '—', 40) }}</td>
                                <td class="qwentry-muted-text">{{ $job['created_at'] ? \Carbon\Carbon::parse($job['created_at'])->diffForHumans() : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
