<?php

namespace App\Console\Commands;

use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DailyTelegramReport extends Command
{
    // Nama perintah untuk dieksekusi
    protected $signature = 'telegram:daily-report';

    // Deskripsi singkat
    protected $description = 'Kirim laporan rekap harian misi ke grup Telegram';

    public function handle()
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (! $token || ! $chatId) {
            $this->error('Token atau Chat ID Telegram belum diatur di .env!');

            return self::FAILURE;
        }

        // Ambil tanggal hari ini
        $today = Carbon::today();

        // Cari misi yang DIBUAT hari ini
        $createdToday = Task::whereDate('created_at', $today)->get();

        // Cari misi yang DISELESAIKAN (Approved/Completed) hari ini
        $completedToday = Task::where('status', 'Completed')
            ->whereDate('updated_at', $today)
            ->get();

        // --- MERAKIT PESAN TELEGRAM ---
        $pesan = "📊 *REKAP HARIAN CREW HQ* 📊\n";
        $pesan .= 'Tanggal: *'.$today->format('d M Y')."*\n\n";

        // Rekap Misi Baru
        $pesan .= '🆕 *Misi Baru (Hari Ini):* '.$createdToday->count()." tugas\n";
        foreach ($createdToday as $task) {
            $pesan .= "▫️ {$task->title}\n";
        }

        // Rekap Misi Selesai
        $pesan .= "\n✅ *Misi Selesai & Cair:* ".$completedToday->count()." tugas\n";
        foreach ($completedToday as $task) {
            $namaStaf = $task->assignee ? $task->assignee->name : 'Seseorang';
            $pesan .= "▫️ {$task->title} (oleh {$namaStaf})\n";
        }

        $pesan .= "\nKerja bagus semuanya! Terus semangat! 🚀";

        // --- MENGIRIM PESAN KE TELEGRAM ---
        try {
            Http::connectTimeout(5)
                ->timeout(30)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $pesan,
                    'parse_mode' => 'Markdown',
                ])->throw();

            $this->info('Laporan harian berhasil dikirim ke Telegram!');
        } catch (\Exception $e) {
            Log::warning('Daily Telegram report failed.', ['exception_type' => $e::class]);
            $this->error('Gagal mengirim laporan ke Telegram. Periksa log aplikasi.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
