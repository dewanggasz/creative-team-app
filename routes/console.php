<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule; // <-- Ini penting agar fitur Schedule bisa berjalan

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// --- JADWAL RESET KOIN OTOMATIS ---
// Perintah ini akan tereksekusi pada tanggal 3 setiap bulan, tepat pada jam 00:00 (Tengah Malam)
Schedule::command('coins:reset-monthly')->monthlyOn(3, '00:00');

// --- JADWAL LAPORAN HARIAN TELEGRAM ---
// Laporan akan dikirim setiap hari pada jam 17:00 (Jam 5 Sore) waktu server.
Schedule::command('telegram:daily-report')->dailyAt('17:00');