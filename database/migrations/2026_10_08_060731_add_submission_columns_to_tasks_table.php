<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // Kolom untuk menyimpan URL hasil kerjaan staf (link IG/TikTok/Drive)
            $table->string('submission_url')->nullable()->after('file_path');
            
            // Kolom untuk menentukan berapa banyak koin yang didapat dari misi ini
            $table->integer('reward_coins')->default(50)->after('submission_url');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['submission_url', 'reward_coins']);
        });
    }
};