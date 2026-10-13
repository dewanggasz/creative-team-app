<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\CoinLog;
use Illuminate\Support\Facades\DB;

class ResetMonthlyCoins extends Command
{
    // Nama perintah yang bisa dipanggil di terminal
    protected $signature = 'coins:reset-monthly';

    // Deskripsi tugas
    protected $description = 'Reset koin bulanan karyawan setiap tanggal 3';

    public function handle()
    {
        // Menggunakan transaksi agar jika ada error di tengah jalan, tidak ada data yang terpotong separuh
        DB::transaction(function () {
            $users = User::all();
            
            foreach ($users as $user) {
                $oldCoins = $user->coins;

                // Catat ke log HANYA jika koin tidak nol
                if ($oldCoins != 0) {
                    CoinLog::create([
                        'user_id' => $user->id,
                        'amount' => -$oldCoins, // Mengurangi semua sisa koin agar menjadi 0
                        'balance_after' => 0,
                        'source_type' => 'Monthly Reset',
                        'description' => 'Reset otomatis sistem bulanan (Tanggal 3)',
                    ]);

                    // Ubah saldo asli menjadi 0
                    $user->update(['coins' => 0]);
                }
            }
        });

        // Pesan sukses di terminal
        $this->info('Koin bulanan berhasil direset ke 0 untuk semua player!');
    }
}