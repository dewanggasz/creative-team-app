<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramListen extends Command
{
    // Nama perintah di terminal
    protected $signature = 'telegram:listen';

    // Deskripsi perintah
    protected $description = 'Mesin pendengar pesan Telegram Advance (Anti-Bug & PDF Reports)';

    public function handle()
    {
        $this->info('🤖 Mesin Bot Telegram AKTIF! Sedang mendengarkan grup... (Tekan Ctrl+C untuk berhenti)');

        $token = config('services.telegram.bot_token');
        if (! $token) {
            $this->error('TELEGRAM_BOT_TOKEN is not configured.');

            return self::FAILURE;
        }

        $offset = 0;

        // Looping tanpa henti agar bot standby terus menerus
        while (true) {
            try {
                // Meminta pesan terbaru dari Telegram (menggunakan metode Long Polling)
                $response = Http::connectTimeout(5)
                    ->timeout(35)
                    ->get("https://api.telegram.org/bot{$token}/getUpdates", [
                        'offset' => $offset,
                        'timeout' => 30,
                    ])
                    ->throw();

                if ($response->successful() && isset($response['result'])) {
                    foreach ($response['result'] as $update) {

                        // ANTI-BUG 1: Selalu perbarui offset di awal agar tidak terjebak infinite loop
                        $offset = $update['update_id'] + 1;

                        if (isset($update['message']['text'])) {
                            $chatId = $update['message']['chat']['id'];
                            $text = $update['message']['text'];

                            $username = $update['message']['from']['username'] ?? null;
                            $firstName = $update['message']['from']['first_name'] ?? 'Player';
                            $messageTime = $update['message']['date'] ?? 0;

                            // ANTI-BUG 2: Abaikan pesan "basi" yang umurnya lebih dari 2 menit (120 detik)
                            if (time() - $messageTime > 120) {
                                continue;
                            }

                            $pesanKecil = strtolower(trim($text));

                            // --- BLOK DETEKSI PERINTAH (COMMAND ROUTER) ---

                            if (str_starts_with($pesanKecil, '/menu') || str_starts_with($pesanKecil, '/help')) {
                                $this->info("Menerima perintah /menu dari @{$username}");
                                $this->prosesMenu($chatId, $token);
                            } elseif (str_starts_with($pesanKecil, '/koin')) {
                                $this->info("Menerima perintah /koin dari @{$username}");
                                $this->prosesCekKoin($chatId, $username, $firstName, $token);
                            } elseif (str_starts_with($pesanKecil, '/profil')) {
                                $this->info("Menerima perintah /profil dari @{$username}");
                                $this->prosesProfil($chatId, $username, $firstName, $token);
                            } elseif (str_starts_with($pesanKecil, '/top')) {
                                $this->info("Menerima perintah /top dari @{$username}");
                                $this->prosesTopLeaderboard($chatId, $token);
                            }

                            // --- PERINTAH GENERATOR PDF REPORT ---
                            elseif (str_starts_with($pesanKecil, '/dailyreport')) {
                                $this->info("Menerima perintah /dailyreport dari @{$username}");
                                $this->prosesReportPDF($chatId, $username, $firstName, $token, 'daily');
                            } elseif (str_starts_with($pesanKecil, '/monthlyreport')) {
                                $this->info("Menerima perintah /monthlyreport dari @{$username}");
                                $this->prosesReportPDF($chatId, $username, $firstName, $token, 'monthly');
                            } elseif (str_starts_with($pesanKecil, '/yearlyreport')) {
                                $this->info("Menerima perintah /yearlyreport dari @{$username}");
                                $this->prosesReportPDF($chatId, $username, $firstName, $token, 'yearly');
                            }
                            // -------------------------------------

                            // Perintah report teks biasa (Legacy)
                            elseif (str_starts_with($pesanKecil, '/reportharian')) {
                                $this->info("Menerima perintah /reportharian dari @{$username}");
                                $this->prosesReport($chatId, $username, $firstName, $token, 'harian');
                            } elseif (str_starts_with($pesanKecil, '/reportbulanan')) {
                                $this->info("Menerima perintah /reportbulanan dari @{$username}");
                                $this->prosesReport($chatId, $username, $firstName, $token, 'bulanan');
                            }
                        }
                    }
                }
            } catch (ConnectionException|RequestException $e) {
                Log::warning('Telegram polling failed.', ['exception_type' => $e::class]);
                $this->error('Koneksi Telegram bermasalah; mencoba menyambung kembali.');
                sleep(2);
            }
        }
    }

    /**
     * Memproses dan mengirim file PDF report ke Telegram
     */
    private function prosesReportPDF($chatId, $username, $firstName, $token, $tipe)
    {
        if (! $username) {
            $this->balasPesan($chatId, $token, "Maaf {$firstName}, sistem tidak mengenali kamu karena belum menyetel Username Telegram.");

            return;
        }

        $cleanUsername = str_replace('@', '', $username);
        $user = User::where('telegram_username', $cleanUsername)->first();

        // Otorisasi Ketat: Hanya Super Admin atau yang punya izin 'Lihat Analytics'
        if (! $user || (! $user->hasRole('Super Admin') && ! $user->can('Lihat Analytics'))) {
            $this->balasPesan($chatId, $token, "⛔ *AKSES DITOLAK*\nMaaf {$firstName}, kamu tidak memiliki otorisasi untuk menarik laporan PDF perusahaan.");

            return;
        }

        $this->balasPesan($chatId, $token, "⏳ *Mempersiapkan Laporan PDF...*\nMesin sedang mengompilasi grafik dan data, mohon tunggu sebentar.");

        $start = null;
        $end = null;
        $now = Carbon::now();
        $periodLabel = '';
        $fileName = '';

        // Menentukan rentang waktu berdasarkan perintah yang diketik
        if ($tipe === 'daily') {
            $start = $now->copy()->startOfDay()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfDay()->format('Y-m-d 23:59:59');
            $periodLabel = 'Harian ('.$now->format('d M Y').')';
            $fileName = 'Laporan_Harian_'.$now->format('Y_m_d').'.pdf';
        } elseif ($tipe === 'monthly') {
            $start = $now->copy()->startOfMonth()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfMonth()->format('Y-m-d 23:59:59');
            $periodLabel = 'Bulanan ('.$now->format('F Y').')';
            $fileName = 'Laporan_Bulanan_'.$now->format('F_Y').'.pdf';
        } elseif ($tipe === 'yearly') {
            $start = $now->copy()->startOfYear()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfYear()->format('Y-m-d 23:59:59');
            $periodLabel = 'Tahunan ('.$now->format('Y').')';
            $fileName = 'Laporan_Tahunan_'.$now->format('Y').'.pdf';
        }

        // --- Proses Pengumpulan Data Persis Seperti di AnalyticsBoard ---
        $rawPlayers = User::whereDoesntHave('roles', function ($q) {
            $q->where('name', 'Super Admin');
        })
            ->withCount(['tasks as completed_tasks' => function ($query) use ($start, $end) {
                $query->where('status', 'Completed')->whereBetween('updated_at', [$start, $end]);
            }])
            ->withSum(['tasks as task_coins' => function ($query) use ($start, $end) {
                $query->where('status', 'Completed')->whereBetween('updated_at', [$start, $end]);
            }], 'reward_coins')
            ->withSum(['coinLogs as manual_coins' => function ($query) use ($start, $end) {
                $query->where('description', '!=', 'Reset otomatis sistem bulanan (Tanggal 3)')
                    ->whereBetween('created_at', [$start, $end]);
            }], 'amount')
            ->get();

        $topPlayers = $rawPlayers->map(function ($player) {
            $player->period_coins = ($player->task_coins ?? 0) + ($player->manual_coins ?? 0);

            return $player;
        })->filter(function ($player) {
            return $player->completed_tasks > 0 || $player->period_coins != 0;
        })->sortByDesc('period_coins')->values();

        $allTasksForCards = Task::whereBetween('created_at', [$start, $end])->get();

        $stats = [
            'digital' => ['total' => 0, 'completed' => 0],
            'email' => ['total' => 0, 'completed' => 0, 'sent' => 0],
            'internal' => ['total' => 0, 'completed' => 0],
        ];

        $digitalPlatforms = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Website'];
        $internalPlatforms = ['Internal Design', 'Print Out'];

        $platformCounts = [];
        $platformERData = [];

        foreach ($allTasksForCards as $task) {
            $platforms = is_array($task->platform) ? $task->platform : (json_decode($task->platform, true) ?? []);
            if (is_string($task->platform) && trim($task->platform) !== '') {
                $platforms = [trim($task->platform)];
            }

            $isDigital = count(array_intersect($platforms, $digitalPlatforms)) > 0;
            $isEmail = in_array('Email', $platforms);
            $isInternal = count(array_intersect($platforms, $internalPlatforms)) > 0;

            if ($isDigital) {
                $stats['digital']['total']++;
                if ($task->status === 'Completed') {
                    $stats['digital']['completed']++;
                }
            }
            if ($isEmail) {
                $stats['email']['total']++;
                if ($task->status === 'Completed') {
                    $stats['email']['completed']++;
                    $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
                    $stats['email']['sent'] += ($savedMetrics['Email']['sent'] ?? 0);
                }
            }
            if ($isInternal) {
                $stats['internal']['total']++;
                if ($task->status === 'Completed') {
                    $stats['internal']['completed']++;
                }
            }

            if ($task->status === 'Completed') {
                $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
                foreach ($platforms as $plat) {
                    if (in_array($plat, ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn'])) {
                        if (! isset($platformCounts[$plat])) {
                            $platformCounts[$plat] = 0;
                            $platformERData[$plat] = ['views' => 0, 'engagements' => 0];
                        }
                        $platformCounts[$plat]++;
                        $pViews = $savedMetrics[$plat]['views'] ?? 0;
                        $pEngage = ($savedMetrics[$plat]['likes'] ?? 0) + ($savedMetrics[$plat]['comments'] ?? 0);
                        $platformERData[$plat]['views'] += $pViews;
                        $platformERData[$plat]['engagements'] += $pEngage;
                    }
                }
            }
        }

        $finalPlatformER = [];
        foreach ($platformERData as $plat => $data) {
            $finalPlatformER[$plat] = $data['views'] > 0 ? round(($data['engagements'] / $data['views']) * 100, 2) : 0;
        }

        $maxCoin = $topPlayers->max('period_coins') ?: 1;
        $tasksList = Task::whereBetween('created_at', [$start, $end])->orderByDesc('created_at')->get();

        try {
            // Merakit Data menjadi Tampilan PDF
            $pdf = Pdf::loadView('pdf.analytics-report', compact(
                'topPlayers', 'stats', 'periodLabel',
                'platformCounts', 'finalPlatformER',
                'maxCoin', 'tasksList'
            ))->setPaper('a4', 'landscape');

            $pdfOutput = $pdf->output();

            // Mengirim File PDF sebagai Dokumen Telegram menggunakan Http Attach
            Http::connectTimeout(5)
                ->timeout(120)
                ->attach('document', $pdfOutput, $fileName)
                ->post("https://api.telegram.org/bot{$token}/sendDocument", [
                    'chat_id' => $chatId,
                    'caption' => "📊 *Laporan {$periodLabel} Siap!*\n\nBerikut adalah dokumen PDF laporan {$tipe} yang kamu minta, Bos {$user->name}.",
                    'parse_mode' => 'Markdown',
                ])
                ->throw();

            $this->info("✅ Laporan PDF {$tipe} berhasil dikirim ke Telegram!");
        } catch (\Exception $e) {
            Log::warning('Telegram PDF report failed.', ['exception_type' => $e::class]);
            $this->balasPesan($chatId, $token, '❌ Gagal menyiapkan atau mengirim laporan PDF. Silakan periksa log aplikasi.');
        }
    }

    /**
     * Menampilkan daftar perintah yang tersedia
     */
    private function prosesMenu($chatId, $token)
    {
        $pesan = "🤖 *CREW HQ COMMAND CENTER* 🤖\n\n";
        $pesan .= "Halo! Berikut adalah perintah yang bisa kamu gunakan:\n\n";

        $pesan .= "🎮 *Untuk Semua Staf:*\n";
        $pesan .= "🔹 `/profil` - Cek status, role, dan total misi selesai\n";
        $pesan .= "🔹 `/koin` - Cek sisa saldo koinmu saat ini\n";
        $pesan .= "🔹 `/top` - Lihat 3 player sultan (Koin terbanyak)\n\n";

        $pesan .= "🛡️ *Khusus Super Admin & Tim Analytics:*\n";
        $pesan .= "🔸 `/dailyreport` - Tarik PDF Kinerja Hari Ini\n";
        $pesan .= "🔸 `/monthlyreport` - Tarik PDF Kinerja Sebulan Penuh\n";
        $pesan .= "🔸 `/yearlyreport` - Tarik PDF Kinerja Tahunan\n";
        $pesan .= "🔸 `/reportharian` - Rekap Teks Ringkas Hari Ini\n";
        $pesan .= "🔸 `/reportbulanan` - Rekap Teks Ringkas Bulan Ini\n\n";

        $pesan .= '_Ketik salah satu perintah di atas untuk mencoba!_';

        $this->balasPesan($chatId, $token, $pesan);
    }

    /**
     * Menampilkan profil lengkap pemain
     */
    private function prosesProfil($chatId, $username, $firstName, $token)
    {
        if (! $username) {
            $this->balasPesan($chatId, $token, "Halo {$firstName}, atur Username Telegram di profil webmu dulu ya!");

            return;
        }
        $cleanUsername = str_replace('@', '', $username);
        $user = User::withCount(['tasks' => function ($query) {
            $query->where('status', 'Completed');
        }])
            ->where('telegram_username', $cleanUsername)->first();

        if ($user) {
            $role = $user->roles->pluck('name')->first() ?? 'Belum ada Class';
            $pesan = "👤 *PROFIL PLAYER: {$user->name}* 👤\n\n";
            $pesan .= "🎓 *Class/Role:* {$role}\n";
            $pesan .= "🪙 *Saldo Koin:* {$user->coins} C\n";
            $pesan .= "✅ *Total Misi Selesai:* {$user->tasks_count} tugas\n\n";
            $pesan .= ($user->tasks_count > 10) ? '🔥 _Luar biasa! Kamu adalah pekerja keras._' : '🌱 _Ayo selesaikan lebih banyak misi di web!_';
        } else {
            $pesan = "Maaf {$firstName}, username Telegram (@{$username}) belum terdaftar di sistem Web Crew HQ.";
        }
        $this->balasPesan($chatId, $token, $pesan);
    }

    /**
     * Menampilkan Top 3 Leaderboard
     */
    private function prosesTopLeaderboard($chatId, $token)
    {
        $topUsers = User::whereDoesntHave('roles', function ($q) {
            $q->where('name', 'Super Admin');
        })
            ->orderByDesc('coins')->take(3)->get();
        $pesan = "🏆 *TOP 3 SULTAN CREW HQ* 🏆\n\n";
        $medals = ['🥇', '🥈', '🥉'];
        if ($topUsers->isEmpty()) {
            $pesan .= 'Belum ada pergerakan koin di sistem.';
        } else {
            foreach ($topUsers as $index => $user) {
                $medali = $medals[$index] ?? '🏅';
                $pesan .= "{$medali} *{$user->name}* - {$user->coins} 🪙\n";
            }
        }
        $pesan .= "\n_Ayo kumpulkan koin dan kejar posisi teratas!_";
        $this->balasPesan($chatId, $token, $pesan);
    }

    /**
     * Logika untuk memproses perintah /koin
     */
    private function prosesCekKoin($chatId, $username, $firstName, $token)
    {
        if (! $username) {
            $this->balasPesan($chatId, $token, "Halo {$firstName}, atur Username Telegram di profil webmu dulu ya!");

            return;
        }
        $cleanUsername = str_replace('@', '', $username);
        $user = User::where('telegram_username', $cleanUsername)->first();

        if ($user) {
            $pesan = "Halo *{$user->name}*! 👋\n\nSisa koinmu saat ini adalah: *{$user->coins} 🪙*\nTerus kumpulkan koin dari Mission Board ya!";
        } else {
            $pesan = "Maaf {$firstName}, username Telegram (@{$username}) belum terhubung dengan akun Crew HQ mana pun.";
        }
        $this->balasPesan($chatId, $token, $pesan);
    }

    /**
     * Logika untuk memproses perintah Teks /reportharian dan /reportbulanan
     */
    private function prosesReport($chatId, $username, $firstName, $token, $tipe)
    {
        if (! $username) {
            $this->balasPesan($chatId, $token, "Maaf {$firstName}, sistem tidak mengenali kamu.");

            return;
        }
        $cleanUsername = str_replace('@', '', $username);
        $user = User::where('telegram_username', $cleanUsername)->first();

        if (! $user) {
            $this->balasPesan($chatId, $token, "Maaf {$firstName}, akun Telegram-mu belum terdaftar.");

            return;
        }
        if (! $user->hasRole('Super Admin') && ! $user->can('Lihat Analytics')) {
            $this->balasPesan($chatId, $token, "⛔ *AKSES DITOLAK*\nMaaf {$user->name}, kamu tidak memiliki otorisasi untuk menarik laporan ini.");

            return;
        }

        $now = Carbon::now();
        $pesan = '';

        if ($tipe === 'harian') {
            $created = Task::whereDate('created_at', $now->today())->count();
            $completedTasks = Task::where('status', 'Completed')->whereDate('updated_at', $now->today())->get();
            $pesan .= "📊 *REPORT HARIAN (REAL-TIME)* 📊\nTanggal: *".$now->format('d M Y')."*\nDiminta oleh: {$user->name}\n\n🆕 *Misi Dibuat Hari Ini:* {$created} tugas\n✅ *Misi Selesai Hari Ini:* ".$completedTasks->count()." tugas\n\n";
            if ($completedTasks->count() > 0) {
                $pesan .= "🏆 *Rincian Selesai:*\n";
                foreach ($completedTasks as $task) {
                    $namaStaf = $task->assignee ? $task->assignee->name : 'Seseorang';
                    $pesan .= "▫️ {$task->title} (oleh {$namaStaf})\n";
                }
            }
        } elseif ($tipe === 'bulanan') {
            $created = Task::whereMonth('created_at', $now->month)->whereYear('created_at', $now->year)->count();
            $completedTasks = Task::where('status', 'Completed')->whereMonth('updated_at', $now->month)->whereYear('updated_at', $now->year)->get();
            $totalCoins = $completedTasks->sum('reward_coins');
            $pesan .= "📈 *REPORT BULANAN (REAL-TIME)* 📈\nBulan: *".$now->format('F Y')."*\nDiminta oleh: {$user->name}\n\n📋 *Total Misi Dibuat:* {$created} tugas\n✅ *Total Misi Diselesaikan:* ".$completedTasks->count()." tugas\n💰 *Total Koin Dicairkan:* {$totalCoins} 🪙\n\n";
        }
        $this->balasPesan($chatId, $token, $pesan);
    }

    /**
     * Fungsi pembantu untuk mengirim pesan teks biasa ke Telegram
     */
    private function balasPesan($chatId, $token, $pesan)
    {
        Http::connectTimeout(5)
            ->timeout(15)
            ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $pesan,
                'parse_mode' => 'Markdown',
                'disable_web_page_preview' => true,
            ])
            ->throw();
        $this->info('✅ Balasan berhasil dikirim ke grup/chat!');
    }
}
