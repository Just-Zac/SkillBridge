<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'project_completion_id')) {
                $table->foreignId('project_completion_id')
                    ->nullable()
                    ->after('project_id')
                    ->constrained('project_completions')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('reviews', 'reviewer_role')) {
                $table->string('reviewer_role', 32)->nullable()->after('reviewee_id');
            }

            if (! Schema::hasColumn('reviews', 'communication_rating')) {
                $table->unsignedTinyInteger('communication_rating')->nullable()->after('rating');
            }

            if (! Schema::hasColumn('reviews', 'quality_rating')) {
                $table->unsignedTinyInteger('quality_rating')->nullable()->after('communication_rating');
            }

            if (! Schema::hasColumn('reviews', 'timeliness_rating')) {
                $table->unsignedTinyInteger('timeliness_rating')->nullable()->after('quality_rating');
            }

            if (! Schema::hasColumn('reviews', 'weight')) {
                $table->decimal('weight', 5, 2)->default(1.00)->after('comment');
            }

            if (! Schema::hasColumn('reviews', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('reviewed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $columns = [
                'project_completion_id',
                'reviewer_role',
                'communication_rating',
                'quality_rating',
                'timeliness_rating',
                'weight',
                'submitted_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('reviews', $column)) {
                    if ($column === 'project_completion_id') {
                        $table->dropConstrainedForeignId('project_completion_id');
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });
    }
};