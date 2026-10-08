<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Melacak berapa kali karyawan sudah mengklaim Jackpot Milestone
            $table->integer('milestone_claims')->default(0)->after('coins');
            // Mencegah klaim Daily Login berkali-kali di hari yang sama
            $table->date('last_daily_claim')->nullable()->after('milestone_claims');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['milestone_claims', 'last_daily_claim']);
        });
    }
};