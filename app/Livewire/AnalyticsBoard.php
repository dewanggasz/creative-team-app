<?php

namespace App\Livewire;

use App\Models\CoinLog;
use App\Models\ReportInsight;
use App\Models\Task;
use App\Models\User;
use App\Services\AiInsight\AiInsightService;
use App\Services\AiInsight\AiProviderException;
use App\Services\AiInsight\InsightContextBuilder;
use App\Services\AiInsight\InsightPrompt;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class AnalyticsBoard extends Component
{
    use WithPagination;

    // Kunci snapshot insight khusus untuk filter "Sepanjang waktu".
    private const ALL_TIME_START = '2000-01-01';
    private const ALL_TIME_END = '2099-12-31';

    // Platform di luar sosial media. Misi dengan platform ini masuk section "Detail konten".
    // (Sosial media sendiri ada di InsightContextBuilder::SOCIAL.)
    private const NON_SOCIAL_PLATFORMS = ['Email', 'Website', 'Internal Design', 'Print Out'];

    // Nama halaman paginasi untuk section "Detail konten" (section metrik memakai 'page').
    private const KONTEN_PAGE = 'kontenPage';

    public $filterPeriod = 'this_month';
    public $startDate = '';
    public $endDate = '';
    public $filterPlatform = 'All';

    // --- PROPERTI AI INSIGHT ---
    public $aiIssue = '';
    public $aiSolution = '';
    public $aiMeta = '';
    // ---------------------------

    public $metrics = [];
    public $socialPlatforms = InsightContextBuilder::SOCIAL;

    public $selectedUserId = null;

    public function updatingFilterPeriod() { $this->resetTablePages(); }
    public function updatingStartDate() { $this->resetTablePages(); }
    public function updatingEndDate() { $this->resetTablePages(); }
    public function updatingFilterPlatform() { $this->resetPage(); }

    /** Kembali ke halaman 1 untuk kedua daftar (metrik sosmed & detail konten). */
    private function resetTablePages(): void
    {
        $this->resetPage();
        $this->resetPage(self::KONTEN_PAGE);
    }

    // --- HOOKS SETELAH FILTER BERUBAH ---
    public function updatedFilterPeriod() { $this->loadInsights(); }
    public function updatedStartDate() { $this->loadInsights(); }
    public function updatedEndDate() { $this->loadInsights(); }

    // ==================================================================
    // Helper umum
    // ==================================================================

    /**
     * Memparsing platform sebuah misi. Bisa menerima model Task (disarankan,
     * karena data lama berformat teks biasa ikut terbaca) atau nilai mentah.
     */
    public function parsePlatforms($taskOrValue)
    {
        return InsightContextBuilder::platformsOf($taskOrValue);
    }

    private function canViewAnalytics(): bool
    {
        $user = Auth::user();

        return $user && ($user->hasRole('Super Admin') || $user->can('Lihat Analytics'));
    }

    private function ensureCanViewAnalytics(): void
    {
        abort_unless($this->canViewAnalytics(), 403);
    }

    /** Rentang tanggal untuk query. [null, null] berarti tanpa filter (sepanjang waktu). */
    private function getPeriodDates(): array
    {
        $now = Carbon::now();

        return match (true) {
            $this->filterPeriod === 'this_week' => [
                $now->copy()->startOfWeek()->format('Y-m-d 00:00:00'),
                $now->copy()->endOfWeek()->format('Y-m-d 23:59:59'),
            ],
            $this->filterPeriod === 'this_month' => [
                $now->copy()->startOfMonth()->format('Y-m-d 00:00:00'),
                $now->copy()->endOfMonth()->format('Y-m-d 23:59:59'),
            ],
            $this->filterPeriod === 'custom' && $this->startDate && $this->endDate => [
                $this->startDate . ' 00:00:00',
                $this->endDate . ' 23:59:59',
            ],
            default => [null, null],
        };
    }

    private function periodLabel(): string
    {
        return match (true) {
            $this->filterPeriod === 'this_week' => 'Minggu Ini',
            $this->filterPeriod === 'this_month' => 'Bulan Ini (' . Carbon::now()->format('F Y') . ')',
            $this->filterPeriod === 'custom' && $this->startDate && $this->endDate =>
                Carbon::parse($this->startDate)->format('d M Y') . ' - ' . Carbon::parse($this->endDate)->format('d M Y'),
            $this->filterPeriod === 'all_time' => 'Sepanjang Waktu',
            default => 'Bulan Ini',
        };
    }

    /** Kunci baris ReportInsight untuk periode aktif, atau null bila tanggal custom belum lengkap. */
    private function insightKey(): ?array
    {
        if ($this->filterPeriod === 'all_time') {
            return ['start_date' => self::ALL_TIME_START, 'end_date' => self::ALL_TIME_END];
        }

        [$start, $end] = $this->getPeriodDates();
        if (! $start || ! $end) {
            return null;
        }

        return [
            'start_date' => Carbon::parse($start)->format('Y-m-d'),
            'end_date' => Carbon::parse($end)->format('Y-m-d'),
        ];
    }

    private function formatMeta(?ReportInsight $insight): string
    {
        if (! $insight) {
            return '';
        }

        if (! $insight->ai_provider || ! $insight->generated_at) {
            return $insight->updated_at ? 'Terakhir disimpan ' . $insight->updated_at->format('d M Y, H.i') . '.' : '';
        }

        $text = "Dibuat oleh {$insight->ai_provider} ({$insight->ai_model}) pada " . $insight->generated_at->format('d M Y, H.i');

        $editedLater = $insight->updated_at && $insight->updated_at->gt($insight->generated_at->copy()->addSeconds(5));

        return $text . ($editedLater ? ', lalu diedit ' . $insight->updated_at->format('d M Y, H.i') . '.' : '.');
    }

    // ==================================================================
    // AI Insight
    // ==================================================================

    /** Memuat insight tersimpan untuk periode aktif. */
    public function loadInsights()
    {
        $key = $this->insightKey();
        $insight = $key ? ReportInsight::where($key)->first() : null;

        $this->aiIssue = $insight->issue ?? '';
        $this->aiSolution = $insight->solution ?? '';
        $this->aiMeta = $this->formatMeta($insight);
    }

    /** Meminta AI (dengan cadangan otomatis) menganalisis periode aktif. */
    public function generateAIInsight()
    {
        $this->ensureCanViewAnalytics();

        $key = $this->insightKey();
        if (! $key) {
            session()->flash('error', 'Pilih tanggal awal dan akhir terlebih dahulu.');
            return;
        }

        // Beri PHP waktu sedikit lebih lama dari batas total percobaan AI.
        @set_time_limit((int) config('ai.total_budget', 55) + 30);

        [$start, $end] = $this->getPeriodDates();
        $label = $this->periodLabel()
            . ($start ? ' (' . Carbon::parse($start)->format('d M Y') . ' s/d ' . Carbon::parse($end)->format('d M Y') . ')' : '');

        $context = app(InsightContextBuilder::class)->build($start, $end, $label);

        if (($context['ringkasan_misi']['total'] ?? 0) === 0) {
            session()->flash('error', 'Belum ada misi di periode ini, jadi belum ada yang bisa dianalisis.');
            return;
        }

        try {
            $result = app(AiInsightService::class)->generate(
                InsightPrompt::system(),
                InsightPrompt::user($context),
                InsightPrompt::schema(),
            );
        } catch (AiProviderException $e) {
            Log::error('AI Insight gagal: ' . $e->getMessage());
            session()->flash('error', 'Insight belum bisa dibuat: ' . $e->reason);
            return;
        } catch (\Throwable $e) {
            Log::error('AI Insight error sistem: ' . $e->getMessage(), ['exception' => $e]);
            session()->flash('error', 'Terjadi kesalahan sistem saat membuat insight. Detailnya tercatat di log.');
            return;
        }

        $this->aiIssue = $result['issue'];
        $this->aiSolution = $result['solution'];

        $insight = ReportInsight::updateOrCreate($key, [
            'issue' => $this->aiIssue,
            'solution' => $this->aiSolution,
            'ai_provider' => $result['provider'],
            'ai_model' => $result['model'],
            'generated_at' => now(),
        ]);

        $this->aiMeta = $this->formatMeta($insight);
        $this->dispatch('notifikasi', pesan: "Insight dibuat oleh {$result['provider']}.");
    }

    /** Menyimpan hasil edit manual tanpa harus mengekspor PDF. */
    public function saveInsight()
    {
        $this->ensureCanViewAnalytics();

        $key = $this->insightKey();
        if (! $key) {
            session()->flash('error', 'Pilih tanggal awal dan akhir terlebih dahulu.');
            return;
        }

        $insight = ReportInsight::updateOrCreate($key, [
            'issue' => (string) $this->aiIssue,
            'solution' => (string) $this->aiSolution,
        ]);

        $this->aiMeta = $this->formatMeta($insight->fresh());
        $this->dispatch('notifikasi', pesan: 'Catatan insight tersimpan.');
    }

    // ==================================================================
    // Lifecycle & metrik
    // ==================================================================

    public function mount()
    {
        if (! $this->canViewAnalytics()) {
            session()->flash('error', 'Akses Ditolak! Kamu tidak memiliki izin untuk membuka halaman Analytics. 🚫');
            $this->redirect(route('missions'), navigate: true);
            return;
        }

        $this->loadMetrics();
        $this->loadInsights();
    }

    public function loadMetrics()
    {
        $completedTasks = Task::where('status', 'Completed')->get();
        foreach ($completedTasks as $task) {
            $platforms = $this->parsePlatforms($task);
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
        $this->ensureCanViewAnalytics();

        $task = Task::findOrFail($taskId);

        // Gabungkan dengan data lama, jangan ditimpa. Kolom platform_metrics juga menyimpan
        // data sistem (gdrive_raw_folder, gdrive_result_folder, telegram_message_id) yang
        // dipakai saat misi dihapus. Kunci platform (Instagram, Email, dst.) diganti utuh
        // dengan angka terbaru dari form, kunci lain dibiarkan apa adanya.
        $existing = is_array($task->platform_metrics) ? $task->platform_metrics : [];
        $task->update(['platform_metrics' => array_merge($existing, $this->metrics[$taskId] ?? [])]);
        $this->dispatch('metrik-tersimpan', judul: $task->title);
    }

    public function selectUser($userId)
    {
        $this->selectedUserId = ($this->selectedUserId === $userId) ? null : $userId;
        $this->resetPage('detailPage');
    }

    // ==================================================================
    // Ekspor PDF
    // ==================================================================

    public function exportPDF()
    {
        $this->ensureCanViewAnalytics();

        [$start, $end] = $this->getPeriodDates();
        $periodLabel = $this->periodLabel();

        // Simpan hasil edit textarea sebelum ekspor (berlaku juga untuk "Sepanjang waktu").
        $key = $this->insightKey();
        if ($key && ($this->aiIssue || $this->aiSolution)) {
            ReportInsight::updateOrCreate($key, ['issue' => $this->aiIssue, 'solution' => $this->aiSolution]);
        }

        $topPlayers = app(InsightContextBuilder::class)->leaderboard($start, $end);

        $allTasksForCards = Task::when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->get();
        $stats = [
            'digital' => ['total' => 0, 'completed' => 0],
            'email' => ['total' => 0, 'completed' => 0, 'sent' => 0],
            'internal' => ['total' => 0, 'completed' => 0],
        ];

        $platformCounts = [];
        $platformERData = [];

        foreach ($allTasksForCards as $task) {
            $platforms = $this->parsePlatforms($task);
            $isDigital = count(array_intersect($platforms, InsightContextBuilder::DIGITAL)) > 0;
            $isEmail = in_array('Email', $platforms);
            $isInternal = count(array_intersect($platforms, InsightContextBuilder::INTERNAL)) > 0;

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

            if ($task->status === 'Completed') {
                $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
                foreach ($platforms as $plat) {
                    if (in_array($plat, $this->socialPlatforms)) {
                        if (! isset($platformCounts[$plat])) {
                            $platformCounts[$plat] = 0;
                            $platformERData[$plat] = ['views' => 0, 'engagements' => 0];
                        }
                        $platformCounts[$plat]++;
                        $platformERData[$plat]['views'] += $savedMetrics[$plat]['views'] ?? 0;
                        $platformERData[$plat]['engagements'] += ($savedMetrics[$plat]['likes'] ?? 0) + ($savedMetrics[$plat]['comments'] ?? 0);
                    }
                }
            }
        }

        $finalPlatformER = [];
        foreach ($platformERData as $plat => $data) {
            $finalPlatformER[$plat] = $data['views'] > 0 ? round(($data['engagements'] / $data['views']) * 100, 2) : 0;
        }

        $maxCoin = $topPlayers->max('period_coins') ?: 1;

        $tasksList = Task::when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
            ->orderByDesc('created_at')
            ->get();

        $aiIssue = $this->aiIssue;
        $aiSolution = $this->aiSolution;

        $pdf = Pdf::loadView('pdf.analytics-report', compact(
            'topPlayers', 'stats', 'periodLabel',
            'platformCounts', 'finalPlatformER',
            'maxCoin', 'tasksList', 'aiIssue', 'aiSolution'
        ))->setPaper('a4', 'landscape');

        return response()->streamDownload(fn () => print($pdf->output()), 'Creative_HQ_Report_' . now()->format('Y-m-d') . '.pdf');
    }

    // ==================================================================
    // Render
    // ==================================================================

    /** Paginasi manual untuk koleksi yang sudah disaring lewat PHP. */
    private function paginateCollection(Collection $items, string $pageName, int $perPage = 10): LengthAwarePaginator
    {
        $lastPage = max(1, (int) ceil($items->count() / $perPage));
        $page = min(max(1, LengthAwarePaginator::resolveCurrentPage($pageName)), $lastPage);

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => $pageName]
        );
    }

    public function render()
    {
        $user = Auth::user();
        $isSuperAdmin = $this->canViewAnalytics();

        [$start, $end] = $this->getPeriodDates();

        $topPlayers = collect(); $myStats = [];
        $selectedUserHistory = null; $selectedUserName = '';

        if ($isSuperAdmin) {
            $topPlayers = app(InsightContextBuilder::class)->leaderboard($start, $end);

            if ($this->selectedUserId) {
                $selectedUserObj = User::find($this->selectedUserId);
                $selectedUserName = $selectedUserObj ? $selectedUserObj->name : 'Unknown';

                $tasksHistory = Task::where('assignee_id', $this->selectedUserId)
                    ->where('status', 'Completed')
                    ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
                    ->get()
                    ->map(fn ($t) => (object) [
                        'type' => 'Task',
                        'title' => $t->title,
                        'coins' => $t->reward_coins,
                        'date' => $t->updated_at,
                    ]);

                $logsHistory = CoinLog::where('user_id', $this->selectedUserId)
                    ->where('description', '!=', InsightContextBuilder::RESET_NOTE)
                    ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
                    ->get()
                    ->map(fn ($l) => (object) [
                        'type' => 'Manual',
                        'title' => $l->description ?: $l->source_type,
                        'coins' => $l->amount,
                        'date' => $l->created_at,
                    ]);

                $mergedHistory = $tasksHistory->concat($logsHistory)->sortByDesc('date')->values();

                $currentPage = LengthAwarePaginator::resolveCurrentPage('detailPage');
                $perPage = 5;
                $currentItems = $mergedHistory->slice(($currentPage - 1) * $perPage, $perPage)->all();

                $selectedUserHistory = new LengthAwarePaginator($currentItems, count($mergedHistory), $perPage, $currentPage, [
                    'path' => LengthAwarePaginator::resolveCurrentPath(),
                    'pageName' => 'detailPage',
                ]);
            }
        } else {
            $mine = fn () => Task::where('assignee_id', $user->id)
                ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]));

            $myStats = [
                'completed' => $mine()->where('status', 'Completed')->count(),
                'in_progress' => $mine()->where('status', 'In Progress')->count(),
                'submitted' => $mine()->where('status', 'Submitted')->count(),
                'total_earned' => $mine()->where('status', 'Completed')->sum('reward_coins') ?? 0,
            ];
        }

        $allTasksForCards = Task::when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->get();

        $stats = [
            'digital' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0],
            'email' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0, 'sent' => 0],
            'internal' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0],
        ];

        foreach ($allTasksForCards as $task) {
            $platforms = $this->parsePlatforms($task);
            $status = $task->status;

            $isDigital = count(array_intersect($platforms, InsightContextBuilder::DIGITAL)) > 0;
            $isEmail = in_array('Email', $platforms);
            $isInternal = count(array_intersect($platforms, InsightContextBuilder::INTERNAL)) > 0;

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
            $platforms = $this->parsePlatforms($task);
            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];

            foreach ($platforms as $plat) {
                if (in_array($plat, $this->socialPlatforms)) {
                    if (! isset($platformCounts[$plat])) {
                        $platformCounts[$plat] = 0;
                        $platformERData[$plat] = ['views' => 0, 'engagements' => 0];
                    }
                    $platformCounts[$plat]++;
                    $platformERData[$plat]['views'] += $savedMetrics[$plat]['views'] ?? 0;
                    $platformERData[$plat]['engagements'] += ($savedMetrics[$plat]['likes'] ?? 0) + ($savedMetrics[$plat]['comments'] ?? 0);
                }
            }
        }

        $finalPlatformER = [];
        foreach ($platformERData as $plat => $data) {
            $finalPlatformER[$plat] = $data['views'] > 0 ? round(($data['engagements'] / $data['views']) * 100, 2) : 0;
        }

        // Misi selesai di periode aktif. Dibaca lewat PHP (bukan LIKE di SQL) supaya data
        // platform lama yang berformat teks biasa, dan platform bertanda "/" seperti
        // "X / Twitter", tetap terbaca benar lewat parsePlatforms().
        $completedInPeriod = Task::where('status', 'Completed')
            ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
            ->latest('created_at')
            ->get();

        $platformFilter = in_array($this->filterPlatform, $this->socialPlatforms, true) ? $this->filterPlatform : null;

        $metricTasks = collect();  // Detail metrik konten: hanya misi sosial media
        $kontenTasks = collect();  // Detail konten: misi non sosial media

        foreach ($completedInPeriod as $task) {
            $allPlatforms = $this->parsePlatforms($task);
            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];

            $socialOfTask = array_values(array_intersect($allPlatforms, $this->socialPlatforms));
            $otherOfTask = array_values(array_intersect($allPlatforms, self::NON_SOCIAL_PLATFORMS));

            // --- Misi sosial media (termasuk misi campuran seperti Instagram + Email) ---
            if ($socialOfTask && (! $platformFilter || in_array($platformFilter, $socialOfTask, true))) {
                $taskTotalViews = 0; $taskTotalEngagements = 0;
                $tempPlatformErs = [];

                foreach ($socialOfTask as $plat) {
                    $pViews = $savedMetrics[$plat]['views'] ?? 0;
                    $pEngage = ($savedMetrics[$plat]['likes'] ?? 0) + ($savedMetrics[$plat]['comments'] ?? 0);
                    $taskTotalViews += $pViews;
                    $taskTotalEngagements += $pEngage;
                    $tempPlatformErs[$plat] = $pViews > 0 ? round(($pEngage / $pViews) * 100, 2) : 0;
                }

                $task->parsed_platforms = $socialOfTask;
                $task->platform_ers = $tempPlatformErs;
                $task->calculated_er = $taskTotalViews > 0 ? round(($taskTotalEngagements / $taskTotalViews) * 100, 2) : 0;
                $metricTasks->push($task);
            }

            // --- Misi non sosial media (Email, Website, Internal Design, Print Out) ---
            if ($otherOfTask) {
                $task->konten_platforms = $otherOfTask;
                $task->email_sent = in_array('Email', $otherOfTask, true)
                    ? (int) ($savedMetrics['Email']['sent'] ?? 0)
                    : null;
                $kontenTasks->push($task);
            }
        }

        $paginatedTasksForMetrics = $this->paginateCollection($metricTasks, 'page');
        $paginatedKontenTasks = $this->paginateCollection($kontenTasks, self::KONTEN_PAGE);

        return view('livewire.analytics-board', [
            'isSuperAdmin' => $isSuperAdmin,
            'topPlayers' => $topPlayers,
            'myStats' => $myStats,
            'selectedUserHistory' => $selectedUserHistory,
            'selectedUserName' => $selectedUserName,
            'paginatedTasksForMetrics' => $paginatedTasksForMetrics,
            'paginatedKontenTasks' => $paginatedKontenTasks,
            'chartLabels' => array_keys($platformCounts),
            'chartContentCount' => array_values($platformCounts),
            'chartER' => array_values($finalPlatformER),
            'socialPlatforms' => $this->socialPlatforms,
            'stats' => $stats,
        ]);
    }
}