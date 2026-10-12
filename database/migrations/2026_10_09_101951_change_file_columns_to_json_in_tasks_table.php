<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            // Mengubah kolom menjadi JSON agar bisa menampung Array (banyak link file sekaligus)
            $table->json('file_path')->nullable()->change();
            $table->json('submission_file_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('file_path')->nullable()->change();
            $table->string('submission_file_path')->nullable()->change();
        });
    }
};