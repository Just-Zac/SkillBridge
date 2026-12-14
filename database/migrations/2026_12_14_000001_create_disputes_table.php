<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('disputes')) {
            return;
        }

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->index();
            $table->unsignedBigInteger('milestone_id')->nullable()->index();
            $table->unsignedBigInteger('raised_by')->index();
            $table->unsignedBigInteger('respondent_id')->nullable()->index();
            $table->unsignedBigInteger('assigned_reviewer_id')->nullable()->index();
            $table->string('reviewer_type', 24)->default('system'); // system | human
            $table->string('status', 32)->default('open')->index(); // open | under_review | resolved | dismissed
            $table->string('outcome', 32)->nullable(); // favor_client | favor_freelancer | split | dismissed
            $table->string('reason', 120);
            $table->text('description');
            $table->text('resolution_summary')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disputes');
    }
};