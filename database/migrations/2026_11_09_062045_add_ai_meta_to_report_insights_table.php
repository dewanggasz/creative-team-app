<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Dijalankan saat "php artisan migrate"
    public function up(): void
    {
        Schema::table('report_insights', function (Blueprint $table) {
            $table->string('ai_provider')->nullable()->after('solution');
            $table->string('ai_model')->nullable()->after('ai_provider');
            $table->timestamp('generated_at')->nullable()->after('ai_model');
        });
    }

    // Dijalankan saat "php artisan migrate:rollback" (membatalkan)
    public function down(): void
    {
        Schema::table('report_insights', function (Blueprint $table) {
            $table->dropColumn(['ai_provider', 'ai_model', 'generated_at']);
        });
    }
};