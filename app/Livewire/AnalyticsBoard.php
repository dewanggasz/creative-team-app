<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Task;
use App\Models\CoinLog;
use App\Models\ReportInsight; // <-- Tambahkan Import Model Baru Ini
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http; // <-- Pastikan HTTP ter-import untuk memanggil Gemini
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf; 

#[Layout('layouts.admin')]
class AnalyticsBoard extends Component
{
    use WithPagination;

    public $filterPeriod = 'this_month'; 
    public $startDate = '';
    public $endDate = '';
    public $filterPlatform = 'All';

    // --- PROPERTI AI INSIGHT ---
    public $aiIssue = '';
    public $aiSolution = '';
    // ---------------------------

    public $metrics = [];
    public $socialPlatforms = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn'];
    
    public $selectedUserId = null;

    public function updatingFilterPeriod() { $this->resetPage(); }
    public function updatingStartDate() { $this->resetPage(); }
    public function updatingEndDate() { $this->resetPage(); }
    public function updatingFilterPlatform() { $this->resetPage(); }

    // --- HOOKS SETELAH FILTER BERUBAH ---
    public function updatedFilterPeriod() { $this->loadInsights(); }
    public function updatedStartDate() { $this->loadInsights(); }
    public function updatedEndDate() { $this->loadInsights(); }

    /**
     * Memparsing format platform yang berbeda-beda
     */
    public function parsePlatforms($platformData)
    {
        if (is_array($platformData)) {
            return $platformData;
        }
        $decoded = json_decode($platformData, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        if (is_string($platformData) && trim($platformData) !== '') {
            return [trim($platformData)];
        }

        return [];
    }

    /**
     * Mendapatkan rentang tanggal yang konsisten
     */
    private function getPeriodDates()
    {
        $start = null; $end = null; $now = Carbon::now();
        if ($this->filterPeriod === 'this_week') {
            $start = $now->copy()->startOfWeek()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfWeek()->format('Y-m-d 23:59:59');
        } elseif ($this->filterPeriod === 'this_month') {
            $start = $now->copy()->startOfMonth()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfMonth()->format('Y-m-d 23:59:59');
        } elseif ($this->filterPeriod === 'custom' && $this->startDate && $this->endDate) {
            $start = $this->startDate . ' 00:00:00';
            $end = $this->endDate . ' 23:59:59';
        }
        return [$start, $end];
    }

    /**
     * Memuat Insight dari database jika sudah pernah di-generate
     */
    public function loadInsights()
    {
        [$start, $end] = $this->getPeriodDates();
        if ($start && $end) {
            $insight = ReportInsight::where('start_date', Carbon::parse($start)->format('Y-m-d'))
                                    ->where('end_date', Carbon::parse($end)->format('Y-m-d'))
                                    ->first();
            $this->aiIssue = $insight->issue ?? '';
            $this->aiSolution = $insight->solution ?? '';
        } else {
            $this->aiIssue = ''; $this->aiSolution = '';
        }
    }

    /**
     * Sihir Gemini AI: Menganalisis data dan memberikan Issue & Solution
     */
    public function generateAIInsight()
    {
        // Paksa baca dari env jika config belum ter-refresh
        $apiKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');
        if (!$apiKey) {
            session()->flash('error', 'Kunci API Gemini belum dikonfigurasi di .env!');
            return;
        }

        [$start, $end] = $this->getPeriodDates();
        if (!$start || !$end) {
            session()->flash('error', 'Tentukan rentang waktu terlebih dahulu!');
            return;
        }

        // Kumpulkan data mentah untuk disuapkan ke AI
        $completedTasksCount = Task::where('status', 'Completed')->whereBetween('updated_at', [$start, $end])->count();
        $totalCoins = Task::where('status', 'Completed')->whereBetween('updated_at', [$start, $end])->sum('reward_coins');
        
        $topPlayer = User::whereDoesntHave('roles', fn($q) => $q->where('name', 'Super Admin'))
            ->withSum(['tasks' => fn($q) => $q->where('status', 'Completed')->whereBetween('updated_at', [$start, $end])], 'reward_coins')
            ->orderByDesc('tasks_sum_reward_coins')->first();
            
        $topName = $topPlayer ? $topPlayer->name : 'Belum ada';
        $topCoins = $topPlayer ? ($topPlayer->tasks_sum_reward_coins ?? 0) : 0;

        // --- Kumpulkan Data Ekstra (Kategori Misi & Sosmed) ---
        $allTasks = Task::where('status', 'Completed')->whereBetween('updated_at', [$start, $end])->get();
        $stats = ['digital' => 0, 'email' => 0, 'internal' => 0];
        $platformERData = [];
        
        foreach ($allTasks as $task) {
            $platforms = $this->parsePlatforms($task->platform);
            $isDigital = count(array_intersect($platforms, ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Website'])) > 0;
            $isEmail = in_array('Email', $platforms);
            $isInternal = count(array_intersect($platforms, ['Internal Design', 'Print Out'])) > 0;

            if ($isDigital) $stats['digital']++;
            if ($isEmail) $stats['email']++;
            if ($isInternal) $stats['internal']++;

            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            foreach ($platforms as $plat) {
                if (in_array($plat, $this->socialPlatforms)) {
                    if (!isset($platformERData[$plat])) $platformERData[$plat] = ['views' => 0, 'engagements' => 0];
                    $pViews = $savedMetrics[$plat]['views'] ?? 0;
                    $pEngage = ($savedMetrics[$plat]['likes'] ?? 0) + ($savedMetrics[$plat]['comments'] ?? 0);
                    $platformERData[$plat]['views'] += $pViews;
                    $platformERData[$plat]['engagements'] += $pEngage;
                }
            }
        }

        $erString = "";
        foreach ($platformERData as $plat => $data) {
            $er = $data['views'] > 0 ? round(($data['engagements'] / $data['views']) * 100, 2) : 0;
            $erString .= "- {$plat}: {$er}% ER\n";
        }
        if (empty($erString)) $erString = "- Belum ada metrik Sosmed.\n";

        // Prompt Rekayasa AI (Surat Rahasia yang Diperkaya)
        $prompt = "Kamu adalah Konsultan Manajerial Kreatif Tingkat Senior. Analisis kinerja tim kami berdasarkan data nyata berikut:\n" .
                  "- Periode: " . Carbon::parse($start)->format('d M Y') . " hingga " . Carbon::parse($end)->format('d M Y') . "\n" .
                  "- Total Misi Selesai: {$completedTasksCount} Misi (Rincian: Digital/Sosmed {$stats['digital']}, Email {$stats['email']}, Internal Design {$stats['internal']})\n" .
                  "- Total Koin/Reward Dikeluarkan: {$totalCoins} Koin\n" .
                  "- Top Earner (Kinerja Terbaik): {$topName} ({$topCoins} Koin)\n" .
                  "- Rata-rata Engagement Rate (ER) Sosmed:\n" . $erString . "\n" .
                  "Tugasmu: Hasilkan wawasan strategis dalam format JSON dengan tepat dua kunci:\n" .
                  "1. 'issue': Identifikasi kemungkinan tantangan, bottleneck operasional, penurunan ER, atau ketidakseimbangan tipe tugas berdasarkan data di atas.\n" .
                  "2. 'solution': Rekomendasi tindakan praktis dan taktis untuk periode berikutnya.\n" .
                  "ATURAN MUTLAK: Isi dari 'issue' dan 'solution' HARUS berupa poin-poin (bullet points dengan format - atau •). JANGAN gunakan format paragraf panjang. Jawab HANYA dengan JSON valid, tanpa bungkus markdown, gunakan bahasa Indonesia yang profesional.";

        try {
            // PERBAIKAN JARINGAN AMAN: Hapus withoutVerifying(), paksa gunakan IPv4 untuk mengatasi Bug cURL 28 (Timeout) di Windows
            $response = Http::withOptions([
                    'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
                ])
                ->connectTimeout(15)
                ->timeout(120)
                ->withHeaders([
                'Content-Type' => 'application/json'
            ])->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent?key={$apiKey}", [
                'contents' => [
                    ['parts' => [['text' => $prompt]]]
                ],
                'generationConfig' => [
                    'response_mime_type' => 'application/json'
                ]
            ]);

            if ($response->successful()) {
                $result = $response->json();
                $textContent = $result['candidates'][0]['content']['parts'][0]['text'] ?? '{}';
                
                // MENCEGAH BUG: Buka bungkus markdown jika AI bandel
                $textContent = trim($textContent);
                if (str_starts_with($textContent, '```json')) {
                    $textContent = substr($textContent, 7);
                } elseif (str_starts_with($textContent, '```')) {
                    $textContent = substr($textContent, 3);
                }
                if (str_ends_with($textContent, '```')) {
                    $textContent = substr($textContent, 0, -3);
                }
                $textContent = trim($textContent);
                
                $aiData = json_decode($textContent, true);

                // Periksa apakah JSON benar-benar terbaca
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new \Exception('Format JSON tidak valid dari Gemini: ' . $textContent);
                }

                $this->aiIssue = $aiData['issue'] ?? 'Gagal memproses Issue.';
                $this->aiSolution = $aiData['solution'] ?? 'Gagal memproses Solution.';

                // Simpan langsung ke database (Snapshot)
                ReportInsight::updateOrCreate(
                    ['start_date' => Carbon::parse($start)->format('Y-m-d'), 'end_date' => Carbon::parse($end)->format('Y-m-d')],
                    ['issue' => $this->aiIssue, 'solution' => $this->aiSolution]
                );

                $this->dispatch('metrik-tersimpan', judul: 'AI Insight Berhasil Di-generate');
            } else {
                \Illuminate\Support\Facades\Log::error('Gemini API Response Error: ' . $response->body());
                session()->flash('error', 'Gagal menghubungi server Gemini AI. Silakan coba lagi.');
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Gemini Exception Error: ' . $e->getMessage());
            session()->flash('error', 'Kesalahan Sistem AI: ' . $e->getMessage());
        }
    }

    public function mount() 
    { 
        // Cek Izin: Hanya Super Admin atau yang punya izin 'Lihat Analytics'
        if (!Auth::user()->hasRole('Super Admin') && !Auth::user()->can('Lihat Analytics')) {
            session()->flash('error', 'Akses Ditolak! Kamu tidak memiliki izin untuk membuka halaman Analytics. 🚫');
            $this->redirect(route('missions'), navigate: true);
            return;
        }

        $this->loadMetrics(); 
        $this->loadInsights(); // <-- Load insight saat halaman pertama kali dibuka
    }

    public function loadMetrics()
    {
        $completedTasks = Task::where('status', 'Completed')->get();
        foreach ($completedTasks as $task) {
            $platforms = $this->parsePlatforms($task->platform);
            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];

            foreach ($platforms as $plat) {
                if (in_array($plat, $this->socialPlatforms)) {
                    $this->metrics[$task->id][$plat] = [
                        'views' => $savedMetrics[$plat]['views'] ?? 0,
                        'likes' => $savedMetrics[$plat]['likes'] ?? 0,
                        'comments' => $savedMetrics[$plat]['comments'] ?? 0,
                    ];
                }
                if ($plat === 'Email') {
                    $this->metrics[$task->id]['Email'] = ['sent' => $savedMetrics['Email']['sent'] ?? 0];
                }
            }
        }
    }

    public function saveMetrics($taskId)
    {
        // Pengecekan Izin: Super Admin atau punya izin 'Lihat Analytics'
        if (!Auth::user()->hasRole('Super Admin') && !Auth::user()->can('Lihat Analytics')) abort(403);

        $task = Task::findOrFail($taskId);
        $task->update(['platform_metrics' => $this->metrics[$taskId] ?? []]);
        $this->dispatch('metrik-tersimpan', judul: $task->title);
    }

    public function selectUser($userId)
    {
        $this->selectedUserId = ($this->selectedUserId === $userId) ? null : $userId;
        $this->resetPage('detailPage'); 
    }

    public function exportPDF()
    {
        // Pengecekan Izin: Super Admin atau punya izin 'Lihat Analytics'
        if (!Auth::user()->hasRole('Super Admin') && !Auth::user()->can('Lihat Analytics')) abort(403);

        $start = null; $end = null; $now = Carbon::now();
        $periodLabel = 'Bulan Ini';

        if ($this->filterPeriod === 'this_week') {
            $start = $now->copy()->startOfWeek()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfWeek()->format('Y-m-d 23:59:59');
            $periodLabel = 'Minggu Ini';
        } elseif ($this->filterPeriod === 'this_month') {
            $start = $now->copy()->startOfMonth()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfMonth()->format('Y-m-d 23:59:59');
            $periodLabel = 'Bulan Ini (' . $now->format('F Y') . ')';
        } elseif ($this->filterPeriod === 'custom' && $this->startDate && $this->endDate) {
            $start = $this->startDate . ' 00:00:00';
            $end = $this->endDate . ' 23:59:59';
            $periodLabel = \Carbon\Carbon::parse($this->startDate)->format('d M Y') . ' - ' . \Carbon\Carbon::parse($this->endDate)->format('d M Y');
        } elseif ($this->filterPeriod === 'all_time') {
            $periodLabel = 'Sepanjang Waktu';
        }

        // SIMPAN MANUAL TEXTAREA JIKA ADA PERUBAHAN SEBELUM EXPORT
        if ($start && $end && ($this->aiIssue || $this->aiSolution)) {
            ReportInsight::updateOrCreate(
                ['start_date' => \Carbon\Carbon::parse($start)->format('Y-m-d'), 'end_date' => \Carbon\Carbon::parse($end)->format('Y-m-d')],
                ['issue' => $this->aiIssue, 'solution' => $this->aiSolution]
            );
        }

        $rawPlayers = User::whereDoesntHave('roles', function($q) { $q->where('name', 'Super Admin'); })
            ->withCount(['tasks as completed_tasks' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }])
            ->withSum(['tasks as task_coins' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }], 'reward_coins')
            ->withSum(['coinLogs as manual_coins' => function($query) use ($start, $end) {
                $query->where('description', '!=', 'Reset otomatis sistem bulanan (Tanggal 3)')
                      ->when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]));
            }], 'amount')
            ->get();

        $topPlayers = $rawPlayers->map(function($player) {
            $player->period_coins = ($player->task_coins ?? 0) + ($player->manual_coins ?? 0);
            return $player;
        })->filter(function($player) { 
            return $player->completed_tasks > 0 || $player->period_coins != 0; 
        })->sortByDesc('period_coins')->values();

        $allTasksForCards = Task::when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]))->get();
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
            $platforms = $this->parsePlatforms($task->platform);
            $isDigital = count(array_intersect($platforms, $digitalPlatforms)) > 0;
            $isEmail = in_array('Email', $platforms);
            $isInternal = count(array_intersect($platforms, $internalPlatforms)) > 0;

            if ($isDigital) {
                $stats['digital']['total']++;
                if ($task->status === 'Completed') $stats['digital']['completed']++;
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
                if ($task->status === 'Completed') $stats['internal']['completed']++;
            }

            if($task->status === 'Completed') {
                $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
                foreach ($platforms as $plat) {
                    if (in_array($plat, $this->socialPlatforms)) {
                        if (!isset($platformCounts[$plat])) {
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
        
        $tasksList = Task::when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]))
            ->orderByDesc('created_at')
            ->get();
            
        // Tarik variabel ke view PDF
        $aiIssue = $this->aiIssue;
        $aiSolution = $this->aiSolution;

        $pdf = Pdf::loadView('pdf.analytics-report', compact(
            'topPlayers', 'stats', 'periodLabel', 
            'platformCounts', 'finalPlatformER', 
            'maxCoin', 'tasksList', 'aiIssue', 'aiSolution'
        ))->setPaper('a4', 'landscape'); 
        
        return response()->streamDownload(fn () => print($pdf->output()), "Creative_HQ_Report_".now()->format('Y-m-d').".pdf");
    }

    public function render()
    {
        $user = Auth::user(); 
        // Pengecekan Izin untuk Tampilan
        $isSuperAdmin = $user->hasRole('Super Admin') || $user->can('Lihat Analytics');
        
        $start = null; $end = null; $now = Carbon::now();

        if ($this->filterPeriod === 'this_week') {
            $start = $now->copy()->startOfWeek()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfWeek()->format('Y-m-d 23:59:59');
        } elseif ($this->filterPeriod === 'this_month') {
            $start = $now->copy()->startOfMonth()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfMonth()->format('Y-m-d 23:59:59');
        } elseif ($this->filterPeriod === 'custom' && $this->startDate && $this->endDate) {
            $start = $this->startDate . ' 00:00:00';
            $end = $this->endDate . ' 23:59:59';
        }

        $topPlayers = collect(); $myStats = []; 
        $selectedUserHistory = null; $selectedUserName = '';

        if ($isSuperAdmin) { 
            $rawPlayers = User::whereDoesntHave('roles', function($q) { $q->where('name', 'Super Admin'); })
            ->withCount(['tasks as completed_tasks' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }])
            ->withSum(['tasks as task_coins' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }], 'reward_coins')
            ->withSum(['coinLogs as manual_coins' => function($query) use ($start, $end) {
                $query->where('description', '!=', 'Reset otomatis sistem bulanan (Tanggal 3)')
                      ->when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]));
            }], 'amount')
            ->get();

            $topPlayers = $rawPlayers->map(function($player) {
                $player->period_coins = ($player->task_coins ?? 0) + ($player->manual_coins ?? 0);
                return $player;
            })
            ->filter(function($player) { 
                return $player->completed_tasks > 0 || $player->period_coins != 0; 
            })
            ->sortByDesc('period_coins')
            ->values();

            if ($this->selectedUserId) {
                $selectedUserObj = User::find($this->selectedUserId);
                $selectedUserName = $selectedUserObj ? $selectedUserObj->name : 'Unknown';

                $tasksHistory = Task::where('assignee_id', $this->selectedUserId)
                    ->where('status', 'Completed')
                    ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))
                    ->get()
                    ->map(function($t) {
                        return (object) [
                            'type' => 'Task',
                            'title' => $t->title,
                            'coins' => $t->reward_coins,
                            'date' => $t->updated_at
                        ];
                    });

                $logsHistory = CoinLog::where('user_id', $this->selectedUserId)
                    ->where('description', '!=', 'Reset otomatis sistem bulanan (Tanggal 3)')
                    ->when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]))
                    ->get()
                    ->map(function($l) {
                        return (object) [
                            'type' => 'Manual',
                            'title' => $l->description ?: $l->source_type,
                            'coins' => $l->amount,
                            'date' => $l->created_at
                        ];
                    });

                $mergedHistory = $tasksHistory->concat($logsHistory)->sortByDesc('date')->values();
                
                $currentPage = LengthAwarePaginator::resolveCurrentPage('detailPage');
                $perPage = 5;
                $currentItems = $mergedHistory->slice(($currentPage - 1) * $perPage, $perPage)->all();
                
                $selectedUserHistory = new LengthAwarePaginator($currentItems, count($mergedHistory), $perPage, $currentPage, [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'detailPage'
                ]);
            }
        } else {
            $myStats = [
                'completed' => Task::where('assignee_id', $user->id)->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'in_progress' => Task::where('assignee_id', $user->id)->where('status', 'In Progress')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'submitted' => Task::where('assignee_id', $user->id)->where('status', 'Submitted')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'total_earned' => Task::where('assignee_id', $user->id)->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->sum('reward_coins') ?? 0,
            ];
        }

        $allTasksForCards = Task::when($start && $end, fn($q) => $q->whereBetween('created_at', [$start, $end]))->get();

        $stats = [
            'digital' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0],
            'email' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0, 'sent' => 0],
            'internal' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0],
        ];

        $digitalPlatforms = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Website'];
        $internalPlatforms = ['Internal Design', 'Print Out'];

        foreach ($allTasksForCards as $task) {
            $platforms = $this->parsePlatforms($task->platform);
            $status = $task->status;

            $isDigital = count(array_intersect($platforms, $digitalPlatforms)) > 0;
            $isEmail = in_array('Email', $platforms);
            $isInternal = count(array_intersect($platforms, $internalPlatforms)) > 0;

            if ($isDigital) {
                $stats['digital']['total']++;
                if ($status === 'Completed') $stats['digital']['completed']++;
                elseif (in_array($status, ['In Progress', 'Submitted'])) $stats['digital']['progress']++;
                elseif ($status === 'Available') $stats['digital']['available']++;
            }
            if ($isEmail) {
                $stats['email']['total']++;
                if ($status === 'Completed') {
                    $stats['email']['completed']++;
                    $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
                    $stats['email']['sent'] += ($savedMetrics['Email']['sent'] ?? 0);
                }
                elseif (in_array($status, ['In Progress', 'Submitted'])) $stats['email']['progress']++;
                elseif ($status === 'Available') $stats['email']['available']++;
            }
            if ($isInternal) {
                $stats['internal']['total']++;
                if ($status === 'Completed') $stats['internal']['completed']++;
                elseif (in_array($status, ['In Progress', 'Submitted'])) $stats['internal']['progress']++;
                elseif ($status === 'Available') $stats['internal']['available']++;
            }
        }

        $completedTasksForMetrics = $allTasksForCards->where('status', 'Completed');
        
        $platformCounts = []; $platformERData = []; 
        foreach ($completedTasksForMetrics as $task) {
            $platforms = $this->parsePlatforms($task->platform);
            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];

            foreach ($platforms as $plat) {
                if (in_array($plat, $this->socialPlatforms)) {
                    if (!isset($platformCounts[$plat])) {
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

        $finalPlatformER = [];
        foreach ($platformERData as $plat => $data) {
            $finalPlatformER[$plat] = $data['views'] > 0 ? round(($data['engagements'] / $data['views']) * 100, 2) : 0;
        }

        $queryForTable = Task::where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
        if ($this->filterPlatform !== 'All') {
            $queryForTable->where('platform', 'like', '%' . $this->filterPlatform . '%');
        }
        $paginatedTasksForMetrics = $queryForTable->latest('updated_at')->paginate(10);

        foreach ($paginatedTasksForMetrics as $task) {
            $platforms = $this->parsePlatforms($task->platform);
            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            $task->parsed_platforms = $platforms;
            
            $taskTotalViews = 0; $taskTotalEngagements = 0;
            $tempPlatformErs = []; 
            
            foreach ($platforms as $plat) {
                if (in_array($plat, $this->socialPlatforms)) {
                    $pViews = $savedMetrics[$plat]['views'] ?? 0;
                    $pEngage = ($savedMetrics[$plat]['likes'] ?? 0) + ($savedMetrics[$plat]['comments'] ?? 0);
                    $taskTotalViews += $pViews;
                    $taskTotalEngagements += $pEngage;
                    $tempPlatformErs[$plat] = $pViews > 0 ? round(($pEngage / $pViews) * 100, 2) : 0;
                }
            }
            $task->platform_ers = $tempPlatformErs;
            $task->calculated_er = $taskTotalViews > 0 ? round(($taskTotalEngagements / $taskTotalViews) * 100, 2) : 0;
        }

        return view('livewire.analytics-board', [ 
            'isSuperAdmin' => $isSuperAdmin,
            'topPlayers' => $topPlayers,
            'myStats' => $myStats,
            'selectedUserHistory' => $selectedUserHistory,
            'selectedUserName' => $selectedUserName,
            'paginatedTasksForMetrics' => $paginatedTasksForMetrics,
            'chartLabels' => array_keys($platformCounts),
            'chartContentCount' => array_values($platformCounts),
            'chartER' => array_values($finalPlatformER),
            'socialPlatforms' => $this->socialPlatforms,
            'stats' => $stats,
        ]);
    }
}