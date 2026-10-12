<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

#[Layout('layouts.admin')]
class AnalyticsBoard extends Component
{
    use WithPagination;

    public $filterPeriod = 'this_month'; 
    public $startDate = '';
    public $endDate = '';
    public $filterPlatform = 'All';

    public $metrics = [];
    public $socialPlatforms = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn'];
    
    public $selectedUserId = null;

    public function updatingFilterPeriod() { $this->resetPage(); }
    public function updatingStartDate() { $this->resetPage(); }
    public function updatingEndDate() { $this->resetPage(); }
    public function updatingFilterPlatform() { $this->resetPage(); }

    private function parsePlatforms($platformData)
    {
        if (is_array($platformData)) return $platformData;
        $decoded = json_decode($platformData, true);
        if (is_array($decoded)) return $decoded;
        if (is_string($platformData) && trim($platformData) !== '') return [trim($platformData)];
        return [];
    }

    public function mount() { $this->loadMetrics(); }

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
        if (!Auth::user()->hasRole('Super Admin')) abort(403);

        $task = Task::findOrFail($taskId);
        $task->update(['platform_metrics' => $this->metrics[$taskId] ?? []]);
        $this->dispatch('metrik-tersimpan', judul: $task->title);
    }

    public function selectUser($userId)
    {
        $this->selectedUserId = ($this->selectedUserId === $userId) ? null : $userId;
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user(); 
        $isSuperAdmin = $user->hasRole('Super Admin');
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

        $topPlayers = collect(); $myStats = []; $selectedUserTasks = null; $selectedUserName = '';

        if ($isSuperAdmin) { 
            $topPlayers = User::withTrashed()
            ->whereDoesntHave('roles', function($q) { $q->where('name', 'Super Admin'); })
            ->withCount(['tasks as completed_tasks' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }])
            ->withSum(['tasks as period_coins' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }], 'reward_coins')
            ->orderByDesc('completed_tasks')->orderByDesc('period_coins')->get()
            ->filter(function($player) { return $player->completed_tasks > 0; });

            if ($this->selectedUserId) {
                $selectedUserObj = User::find($this->selectedUserId);
                $selectedUserName = $selectedUserObj ? $selectedUserObj->name : 'Unknown';
                $selectedUserTasks = Task::where('assignee_id', $this->selectedUserId)->where('status', 'Completed')
                    ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))
                    ->latest('updated_at')->paginate(5, ['*'], 'detailPage');
            }
        } else {
            $myStats = [
                'completed' => Task::where('assignee_id', $user->id)->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'in_progress' => Task::where('assignee_id', $user->id)->where('status', 'In Progress')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'submitted' => Task::where('assignee_id', $user->id)->where('status', 'Submitted')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'total_earned' => Task::where('assignee_id', $user->id)->where('status', 'Completed')->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->sum('reward_coins') ?? 0,
            ];
        }

        // ==========================================
        // 1. DATA KARTU DETAIL (ALL TASKS)
        // ==========================================
        // Untuk laporan kartu, kita ambil semua tugas (Available, In Progress, Submitted, Completed) di periode ini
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

        // ==========================================
        // 2. DATA CHART & TABEL (ONLY COMPLETED)
        // ==========================================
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

        // Pagination untuk Tabel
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
            'selectedUserTasks' => $selectedUserTasks,
            'selectedUserName' => $selectedUserName,
            'paginatedTasksForMetrics' => $paginatedTasksForMetrics,
            'chartLabels' => array_keys($platformCounts),
            'chartContentCount' => array_values($platformCounts),
            'chartER' => array_values($finalPlatformER),
            'socialPlatforms' => $this->socialPlatforms,
            'stats' => $stats, // <-- DATA KARTU BARU
        ]);
    }
}