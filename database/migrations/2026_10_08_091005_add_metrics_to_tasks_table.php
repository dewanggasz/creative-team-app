<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // Kolom untuk menghitung metrik sosial media (ER)
            $table->integer('views')->default(0)->after('reward_coins');
            $table->integer('likes')->default(0)->after('views');
            $table->integer('comments')->default(0)->after('likes');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['views', 'likes', 'comments']);
        });
    }
};