<?php
// FEATURE: SHARED-BASE | Roles, skills, projects, profiles | OWNER: Adiyat Shaik

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('proficiency')->default(1)->comment('1=beginner, 2=elementary, 3=intermediate, 4=advanced, 5=expert');
            $table->unique(['user_id', 'skill_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_skills');
    }
};

