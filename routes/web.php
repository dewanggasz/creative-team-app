<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Livewire\MissionBoard; 
use App\Livewire\AnalyticsBoard;
use App\Livewire\PlayerDashboard; // <-- Tambahan untuk Livewire Dashboard
use Illuminate\Support\Facades\Http;


// Route halaman awal (Welcome)
Route::view('/', 'welcome');

// Route halaman Dashboard (Sudah diganti ke Livewire Component)
Route::get('/dashboard', PlayerDashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Route halaman Mission Board
Route::get('/missions', MissionBoard::class)
    ->middleware(['auth', 'verified'])
    ->name('missions');

// Route Halaman DETAIL MISI (BARU)
Route::get('/missions/{id}', App\Livewire\TaskDetail::class)
    ->middleware(['auth', 'verified'])
    ->name('mission.detail');

// Route halaman Analytics
Route::get('/analytics', AnalyticsBoard::class)
    ->middleware(['auth', 'verified'])
    ->name('analytics');

// Route halaman Crew Management (Khusus Admin)
Route::get('/crew', App\Livewire\UserManagement::class)
    ->middleware(['auth', 'verified'])
    ->name('crew');

// Route halaman Calendar
Route::get('/calendar', App\Livewire\ContentCalendar::class)
    ->middleware(['auth', 'verified'])
    ->name('calendar');

// Route halaman Profil bawaan Breeze
Route::view('/profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

// Route Logout Custom kita
Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');

Route::get('/tes-notifikasi-tugas', function () {
    // 1. PARAMETER KONFIGURASI:
    // Mengambil Token dan Chat ID Supergroup (-1004444939045) langsung dari file .env
    $token = env('TELEGRAM_BOT_TOKEN');
    $chatId = env('TELEGRAM_CHAT_ID');

    // 2. VARIABEL DATA TUGAS (Bisa Disesuaikan):
    // Nantinya, data ini akan diambil otomatis dari Database proyek Crew HQ kamu.
    // Untuk sekarang, kita gunakan data contoh (simulasi) terlebih dahulu:
    $judulTugas = 'Desain Poster Instagram Kampanye Baru';
    $namaAnggota = 'Budi (Tim Desain)';
    $poinReward = 50;
    // Mengambil contoh link folder Google Drive dari ID folder di .env milikmu
    $linkGoogleDrive = 'https://drive.google.com/drive/folders/' . env('GOOGLE_DRIVE_FOLDER_ID');

    // 3. MERANGKAI ISI PESAN (Format Markdown):
    // Tanda bintang (*) digunakan untuk menebalkan teks di Telegram.
    // Simbol \n digunakan untuk membuat baris baru (Enter).
    $isiPesan = "🎉 *LAPORAN MISI SELESAI - CREW HQ!* 🎉\n\n"
              . "Halo Tim! Ada tugas baru yang telah diselesaikan:\n\n"
              . "📌 *Nama Tugas:* {$judulTugas}\n"
              . "👤 *Diselesaikan Oleh:* {$namaAnggota}\n"
              . "🪙 *Reward Koin:* +{$poinReward} Poin\n"
              . "📁 *Status File:* Sudah diunggah ke Google Drive\n\n"
              . "Silakan klik tombol di bawah ini untuk memeriksa hasil pekerjaannya:";

    // 4. MEMBUAT TOMBOL INTERAKTIF (Inline Keyboard):
    // Fitur ini akan memunculkan tombol rapi di bawah pesan Telegram yang langsung mengarah ke Google Drive.
    $tombolDrive = [
        'inline_keyboard' => [
            [
                [
                    'text' => '📂 Buka File di Google Drive', // Teks pada tombol (bisa disesuaikan)
                    'url'  => $linkGoogleDrive               // Link tujuan saat tombol diklik
                ]
            ]
        ]
    ];

    // 5. MENGIRIMKAN PESAN KE TELEGRAM:
    // Kita menggunakan Http::withoutVerifying() agar tidak terblokir SSL lokal
    $response = Http::withoutVerifying()
        ->timeout(30)
        ->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id'      => $chatId,
            'text'         => $isiPesan,
            'parse_mode'   => 'Markdown',
            'reply_markup' => json_encode($tombolDrive), // Menyertakan tombol ke dalam pesan
        ])->json();

    // 6. MENAMPILKAN HASIL DI BROWSER:
    return response()->json([
        'Status_Pengiriman' => ($response['ok'] ?? false) ? 'BERHASIL TERKIRIM KE GRUP!' : 'GAGAL',
        'Detail_Respons_Telegram' => $response,
    ]);
});
// Memanggil route bawaan Breeze (login, register, dll)
require __DIR__.'/auth.php';