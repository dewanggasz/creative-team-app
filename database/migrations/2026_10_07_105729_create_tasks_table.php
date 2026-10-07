<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id(); // ID unik untuk setiap tugas
            
            // Info Dasar Misi
            $table->string('title'); // Judul konten/tugas (Misal: "Video Reels Promo Diskon")
            $table->text('description')->nullable(); // Penjelasan detail misi
            
            // Kategori & Status
            $table->string('platform'); // Instagram, TikTok, LinkedIn, dll
            $table->string('status')->default('Draft'); // Draft, In Progress, Review, Approved, Scheduled, Published
            
            // Waktu
            $table->date('due_date')->nullable(); // Tanggal kapan konten ini harus selesai/tayang
            
            // Relasi ke User (Siapa yang mengerjakan tugas ini)
            // nullable() karena saat baru dibuat mungkin belum ada yang di-assign
            // nullOnDelete() agar jika user dihapus, tugasnya tidak ikut terhapus (hanya PIC-nya jadi kosong)
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps(); // otomatis membuat kolom created_at & updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};