<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// --- JADWAL RESET KOIN OTOMATIS ---
// Perintah ini akan tereksekusi pada tanggal 3 setiap bulan, tepat pada jam 00:00 (Tengah Malam)
Schedule::command('coins:reset-monthly')->monthlyOn(3, '00:00');