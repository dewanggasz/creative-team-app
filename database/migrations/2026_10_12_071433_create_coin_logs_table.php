<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            
            $table->integer('amount'); // Jumlah koin (+50 atau -20)
            $table->integer('balance_after'); // Sisa saldo koin setelah transaksi ini
            
            // Kategori transaksi (Task Reward, Daily Login, Manual Add, Manual Deduct, Monthly Reset)
            $table->string('source_type'); 
            
            // Catatan tambahan (Opsional, misal: "Bonus rajin" atau "Denda telat")
            $table->text('description')->nullable(); 
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coin_logs');
    }
};