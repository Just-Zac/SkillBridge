<?php
// FEATURE: F1 | Skill-based freelancer matching | OWNER: Adiyat Shaik

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('freelancer_profiles', function (Blueprint $table) {
            $table->unsignedTinyInteger('years_experience')->default(0)->after('availability');
        });
    }

    public function down(): void
    {
        Schema::table('freelancer_profiles', function (Blueprint $table) {
            $table->dropColumn('years_experience');
        });
    }
};
