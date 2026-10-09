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

    // Filter Waktu Utama
    public $filterPeriod = 'this_month'; 
    public $startDate = '';
    public $endDate = '';

    // Filter Platform untuk Tabel Detail
    public $filterPlatform = 'All';

    // Variabel penampung metrik per platform
    public $metrics = [];
    public $socialPlatforms = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn'];

    // Variabel untuk interaksi klik kartu karyawan
    public $selectedUserId = null;

    // Saat dropdown/filter berubah, reset pagination
    public function updatingFilterPeriod() { $this->resetPage(); }
    public function updatingStartDate() { $this->resetPage(); }
    public function updatingEndDate() { $this->resetPage(); }
    public function updatingFilterPlatform() { $this->resetPage(); }

    // Fungsi bantuan penerjemah cerdas (Bisa baca data text lama maupun JSON array baru)
    private function parsePlatforms($platformData)
    {
        if (is_array($platformData)) return $platformData;
        
        $decoded = json_decode($platformData, true);
        if (is_array($decoded)) return $decoded;
        
        if (is_string($platformData) && trim($platformData) !== '') {
            return [trim($platformData)];
        }
        
        return [];
    }

    public function mount()
    {
        $this->loadMetrics();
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
            }
        }
    }

    public function saveMetrics($taskId)
    {
        if (!Auth::user()->hasRole('Super Admin')) abort(403);

        $task = Task::findOrFail($taskId);
        
        $task->update([
            'platform_metrics' => $this->metrics[$taskId] ?? []
        ]);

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

        $start = null; 
        $end = null; 
        $now = Carbon::now();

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

        $topPlayers = collect();
        $myStats = [];
        $selectedUserTasks = null;
        $selectedUserName = '';

        if ($isSuperAdmin) { 
            // Tambahkan withTrashed() agar mantan karyawan tetap punya Card Leaderboard
            $topPlayers = User::withTrashed()
            ->whereDoesntHave('roles', function($q) { $q->where('name', 'Super Admin'); })
            ->withCount(['tasks as completed_tasks' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')
                      ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }])
            ->withSum(['tasks as period_coins' => function($query) use ($start, $end) {
                $query->where('status', 'Completed')
                      ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));
            }], 'reward_coins')
            ->orderByDesc('completed_tasks')
            ->orderByDesc('period_coins')
            ->get()
            // BARU: Saring data, hanya tampilkan orang yang skor tugas selesainya lebih dari 0
            ->filter(function($player) {
                return $player->completed_tasks > 0;
            });

            if ($this->selectedUserId) {
                $selectedUserObj = User::find($this->selectedUserId);
                $selectedUserName = $selectedUserObj ? $selectedUserObj->name : 'Unknown';

                $selectedUserTasks = Task::where('assignee_id', $this->selectedUserId)
                    ->where('status', 'Completed')
                    ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))
                    ->latest('updated_at')
                    ->paginate(5, ['*'], 'detailPage');
            }
        } else {
            $myStats = [
                'completed' => Task::where('assignee_id', $user->id)->where('status', 'Completed')
                                   ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'in_progress' => Task::where('assignee_id', $user->id)->where('status', 'In Progress')
                                     ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'submitted' => Task::where('assignee_id', $user->id)->where('status', 'Submitted')
                                   ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'total_earned' => Task::where('assignee_id', $user->id)->where('status', 'Completed')
                                      ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))->sum('reward_coins') ?? 0,
            ];
        }

        $allCompletedTasks = Task::where('status', 'Completed')
            ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]))
            ->latest()->get();

        $tasksForCharts = $allCompletedTasks->filter(function($task) {
            $platforms = $this->parsePlatforms($task->platform);
            return count(array_intersect($platforms, $this->socialPlatforms)) > 0;
        });

        $platformCounts = []; 
        $platformERData = []; 

        foreach ($tasksForCharts as $task) {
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

        $queryForTable = Task::where('status', 'Completed')
            ->when($start && $end, fn($q) => $q->whereBetween('updated_at', [$start, $end]));

        if ($this->filterPlatform !== 'All') {
            $queryForTable->where('platform', 'like', '%' . $this->filterPlatform . '%');
        } else {
            $queryForTable->where(function($q) {
                foreach($this->socialPlatforms as $plat) {
                    $q->orWhere('platform', 'like', '%' . $plat . '%');
                }
            });
        }

        $paginatedTasksForMetrics = $queryForTable->latest('updated_at')->paginate(10);

        foreach ($paginatedTasksForMetrics as $task) {
            $platforms = $this->parsePlatforms($task->platform);
            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            
            $task->parsed_platforms = $platforms;
            
            $taskTotalViews = 0;
            $taskTotalEngagements = 0;
            
            foreach ($platforms as $plat) {
                if (in_array($plat, $this->socialPlatforms)) {
                    $pViews = $savedMetrics[$plat]['views'] ?? 0;
                    $pEngage = ($savedMetrics[$plat]['likes'] ?? 0) + ($savedMetrics[$plat]['comments'] ?? 0);
                    $taskTotalViews += $pViews;
                    $taskTotalEngagements += $pEngage;
                }
            }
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
            'socialPlatforms' => $this->socialPlatforms
        ]);
    }
}