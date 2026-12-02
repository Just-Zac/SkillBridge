<?php
// FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->boolean('saved_searches')->default(true)->after('verification');
        });
    }

    public function down(): void
    {
        Schema::table('notification_preferences', function (Blueprint $table) {
            $table->dropColumn('saved_searches');
        });
    }
};
