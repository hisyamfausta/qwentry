<?php

namespace Qwentry\Qwentry\Models;

use Illuminate\Database\Eloquent\Model;

class WorkerHeartbeat extends Model
{
    protected $table = 'qwentry_worker_heartbeats';

    protected $primaryKey = 'worker_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'worker_id',
        'hostname',
        'pid',
        'status',
        'memory_kb',
        'jobs_processed',
        'jobs_failed',
        'last_heartbeat',
    ];

    protected $casts = [
        'pid' => 'integer',
        'memory_kb' => 'integer',
        'jobs_processed' => 'integer',
        'jobs_failed' => 'integer',
        'last_heartbeat' => 'datetime',
    ];

    public function isOnline(int $offlineAfterSeconds = 30): bool
    {
        return $this->last_heartbeat
            && $this->last_heartbeat->diffInSeconds(now()) < $offlineAfterSeconds;
    }

    public function isWorking(): bool
    {
        return $this->status === 'working';
    }

    public function isIdle(): bool
    {
        return $this->status === 'idle';
    }
}
