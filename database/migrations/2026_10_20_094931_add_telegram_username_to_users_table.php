<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fungsi UP dijalankan saat kita mengeksekusi migrasi.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Menambahkan kolom telegram_username
            // nullable() artinya kolom ini boleh dibiarkan kosong (karena staf mungkin belum mengisi profilnya)
            // after('email') artinya posisi kolom ini di database akan diletakkan rapi setelah kolom email
            $table->string('telegram_username')->nullable()->after('email');
        });
    }

    /**
     * Fungsi DOWN dijalankan jika kita ingin membatalkan (Undo/Rollback) migrasi ini.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Menghapus kolom jika dibatalkan
            $table->dropColumn('telegram_username');
        });
    }
};