<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('submission')->default(1);
            $table->text('notes');
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->unique(['user_id', 'kind']);
            $table->index(['status', 'submitted_at']);
        });
        Schema::create('verification_evidence', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verification_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('submission');
            $table->string('kind', 20);
            $table->string('label');
            $table->string('file_path')->nullable();
            $table->foreignId('portfolio_item_id')->nullable()->constrained()->nullOnDelete();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });
        Schema::create('verification_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('verification_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('submission');
            $table->string('decision', 30);
            $table->text('reason');
            $table->text('submission_notes');
            $table->timestamps();
            $table->unique(['verification_request_id', 'submission']);
        });
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->boolean('verification')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropColumn('verification');
        });
        Schema::dropIfExists('verification_decisions');
        Schema::dropIfExists('verification_evidence');
        Schema::dropIfExists('verification_requests');
    }
};
