<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection($this->getConnection())->create('qwentry_job_logs', function (Blueprint $table) {
            $table->id();
            $table->string('connection')->index();
            $table->string('queue')->index();
            $table->string('job');
            $table->string('status')->index();
            $table->longText('payload')->nullable();
            $table->longText('exception')->nullable();
            $table->unsignedInteger('runtime_ms')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('qwentry_job_logs');
    }

    public function getConnection(): ?string
    {
        return config('qwentry.database.connection');
    }
};
