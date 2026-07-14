<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection($this->getConnection())->create('qwentry_worker_heartbeats', function (Blueprint $table) {
            $table->string('worker_id')->primary();
            $table->string('hostname');
            $table->unsignedInteger('pid');
            $table->string('status')->default('idle');
            $table->unsignedBigInteger('memory_kb')->default(0);
            $table->unsignedBigInteger('jobs_processed')->default(0);
            $table->unsignedBigInteger('jobs_failed')->default(0);
            $table->timestamp('last_heartbeat');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('qwentry_worker_heartbeats');
    }

    public function getConnection(): ?string
    {
        return config('qwentry.database.connection');
    }
};
