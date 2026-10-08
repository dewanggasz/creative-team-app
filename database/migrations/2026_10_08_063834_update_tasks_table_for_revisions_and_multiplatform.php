<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // Menambahkan kolom untuk Bos memberikan catatan revisi
            $table->text('revision_notes')->nullable()->after('submission_url');
            
            // Mengubah tipe kolom platform menjadi text agar bisa menampung Array/JSON banyak platform
            $table->text('platform')->change();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('revision_notes');
            // Catatan: rollback tipe data platform bisa diabaikan untuk kasus sederhana ini
        });
    }
};