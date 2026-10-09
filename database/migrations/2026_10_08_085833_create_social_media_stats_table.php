<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_media_stats', function (Blueprint $table) {
            $table->id();
            
            $table->date('record_date'); // Tanggal pencatatan (Misal: 1 Oktober 2026)
            $table->integer('instagram_followers')->default(0);
            $table->integer('tiktok_followers')->default(0);
            
            // Decimal untuk menyimpan angka persentase dengan 2 angka di belakang koma (Misal: 4.50)
            $table->decimal('ig_engagement_rate', 5, 2)->default(0); 
            $table->decimal('tiktok_engagement_rate', 5, 2)->default(0);
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_media_stats');
    }
};