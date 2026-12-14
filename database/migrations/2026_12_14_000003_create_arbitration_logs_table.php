<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('arbitration_logs')) {
            return;
        }

        Schema::create('arbitration_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dispute_id')->index();
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->string('actor_type', 24)->default('system'); // system | human | participant
            $table->string('action', 64); // opened | reviewer_assigned | evidence_submitted | outcome_recorded
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32)->nullable();
            $table->string('outcome', 32)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arbitration_logs');
    }
};