<?php

namespace App\Livewire;

use App\Models\CoinLog;
use App\Models\Task;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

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

    public function updatingFilterPeriod()
    {
        $this->resetPage();
    }

    public function updatingStartDate()
    {
        $this->resetPage();
    }

    public function updatingEndDate()
    {
        $this->resetPage();
    }

    public function updatingFilterPlatform()
    {
        $this->resetPage();
    }

    private function parsePlatforms($platformData)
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

    public function mount()
    {
        // Cek Izin: Hanya Super Admin atau yang punya izin 'Lihat Analytics'
        if (! Auth::user()->hasRole('Super Admin') && ! Auth::user()->can('Lihat Analytics')) {
            session()->flash('error', 'Akses Ditolak! Kamu tidak memiliki izin untuk membuka halaman Analytics. 🚫');
            $this->redirect(route('missions'), navigate: true);

            return;
        }

    }

    public function saveMetrics($taskId)
    {
        // Pengecekan Izin: Super Admin atau punya izin 'Lihat Analytics'
        if (! Auth::user()->hasRole('Super Admin') && ! Auth::user()->can('Lihat Analytics')) {
            abort(403);
        }

        $task = Task::findOrFail($taskId);
        abort_unless($task->status === 'Completed', 403);
        $submittedMetrics = $this->metrics[$taskId] ?? [];
        if (! is_array($submittedMetrics)) {
            $this->addError("metrics.{$taskId}", 'Format metrik tidak valid.');

            return;
        }

        $platformMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
        $taskPlatforms = $this->parsePlatforms($task->platform);

        foreach ($taskPlatforms as $platform) {
            if (in_array($platform, $this->socialPlatforms, true)) {
                $fields = ['views', 'likes', 'comments'];
            } elseif ($platform === 'Email') {
                $fields = ['sent'];
            } else {
                continue;
            }

            $values = $submittedMetrics[$platform] ?? [];
            if (! is_array($values)) {
                $this->addError("metrics.{$taskId}.{$platform}", 'Format metrik tidak valid.');

                return;
            }

            $rules = [];
            foreach ($fields as $field) {
                $rules[$field] = ['required', 'integer', 'min:0', 'max:2147483647'];
            }

            $platformMetrics[$platform] = Validator::make($values, $rules)->validate();
        }

        $task->update(['platform_metrics' => $platformMetrics]);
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
        if (! Auth::user()->hasRole('Super Admin') && ! Auth::user()->can('Lihat Analytics')) {
            abort(403);
        }

        $start = null;
        $end = null;
        $now = Carbon::now();
        $periodLabel = 'Bulan Ini';

        if ($this->filterPeriod === 'this_week') {
            $start = $now->copy()->startOfWeek()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfWeek()->format('Y-m-d 23:59:59');
            $periodLabel = 'Minggu Ini';
        } elseif ($this->filterPeriod === 'this_month') {
            $start = $now->copy()->startOfMonth()->format('Y-m-d 00:00:00');
            $end = $now->copy()->endOfMonth()->format('Y-m-d 23:59:59');
            $periodLabel = 'Bulan Ini ('.$now->format('F Y').')';
        } elseif ($this->filterPeriod === 'custom' && $this->startDate && $this->endDate) {
            $start = $this->startDate.' 00:00:00';
            $end = $this->endDate.' 23:59:59';
            $periodLabel = Carbon::parse($this->startDate)->format('d M Y').' - '.Carbon::parse($this->endDate)->format('d M Y');
        } elseif ($this->filterPeriod === 'all_time') {
            $periodLabel = 'Sepanjang Waktu';
        }

        $rawPlayers = User::whereDoesntHave('roles', function ($q) {
            $q->where('name', 'Super Admin');
        })
            ->withCount(['tasks as completed_tasks' => function ($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]));
            }])
            ->withSum(['tasks as task_coins' => function ($query) use ($start, $end) {
                $query->where('status', 'Completed')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]));
            }], 'reward_coins')
            ->withSum(['coinLogs as manual_coins' => function ($query) use ($start, $end) {
                $query->where('description', '!=', 'Reset otomatis sistem bulanan (Tanggal 3)')
                    ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]));
            }], 'amount')
            ->get();

        $topPlayers = $rawPlayers->map(function ($player) {
            $player->period_coins = ($player->task_coins ?? 0) + ($player->manual_coins ?? 0);

            return $player;
        })->filter(function ($player) {
            return $player->completed_tasks > 0 || $player->period_coins != 0;
        })->sortByDesc('period_coins')->values();

        $allTasksForCards = Task::when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))->get();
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
                    if (in_array($plat, $this->socialPlatforms)) {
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

        $tasksList = Task::when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
            ->orderByDesc('created_at')
            ->get();

        $pdf = Pdf::loadView('pdf.analytics-report', compact(
            'topPlayers', 'stats', 'periodLabel',
            'platformCounts', 'finalPlatformER',
            'maxCoin', 'tasksList'
        ))->setPaper('a4', 'landscape');

        return response()->streamDownload(fn () => print ($pdf->output()), 'Creative_HQ_Report_'.now()->format('Y-m-d').'.pdf');
    }

    public function render()
    {
        $user = Auth::user();
        // Pengecekan Izin untuk Tampilan
        $isSuperAdmin = $user->hasRole('Super Admin') || $user->can('Lihat Analytics');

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
            $start = $this->startDate.' 00:00:00';
            $end = $this->endDate.' 23:59:59';
        }

        $topPlayers = collect();
        $myStats = [];
        $selectedUserHistory = null;
        $selectedUserName = '';

        if ($isSuperAdmin) {
            $rawPlayers = User::whereDoesntHave('roles', function ($q) {
                $q->where('name', 'Super Admin');
            })
                ->withCount(['tasks as completed_tasks' => function ($query) use ($start, $end) {
                    $query->where('status', 'Completed')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]));
                }])
                ->withSum(['tasks as task_coins' => function ($query) use ($start, $end) {
                    $query->where('status', 'Completed')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]));
                }], 'reward_coins')
                ->withSum(['coinLogs as manual_coins' => function ($query) use ($start, $end) {
                    $query->where('description', '!=', 'Reset otomatis sistem bulanan (Tanggal 3)')
                        ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]));
                }], 'amount')
                ->get();

            $topPlayers = $rawPlayers->map(function ($player) {
                $player->period_coins = ($player->task_coins ?? 0) + ($player->manual_coins ?? 0);

                return $player;
            })
                ->filter(function ($player) {
                    return $player->completed_tasks > 0 || $player->period_coins != 0;
                })
                ->sortByDesc('period_coins')
                ->values();

            if ($this->selectedUserId) {
                $selectedUserObj = User::find($this->selectedUserId);
                $selectedUserName = $selectedUserObj ? $selectedUserObj->name : 'Unknown';

                $tasksHistory = Task::where('assignee_id', $this->selectedUserId)
                    ->where('status', 'Completed')
                    ->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]))
                    ->get()
                    ->map(function ($t) {
                        return (object) [
                            'type' => 'Task',
                            'title' => $t->title,
                            'coins' => $t->reward_coins,
                            'date' => $t->updated_at,
                        ];
                    });

                $logsHistory = CoinLog::where('user_id', $this->selectedUserId)
                    ->where('description', '!=', 'Reset otomatis sistem bulanan (Tanggal 3)')
                    ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
                    ->get()
                    ->map(function ($l) {
                        return (object) [
                            'type' => 'Manual',
                            'title' => $l->description ?: $l->source_type,
                            'coins' => $l->amount,
                            'date' => $l->created_at,
                        ];
                    });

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
            $myStats = [
                'completed' => Task::where('assignee_id', $user->id)->where('status', 'Completed')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'in_progress' => Task::where('assignee_id', $user->id)->where('status', 'In Progress')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'submitted' => Task::where('assignee_id', $user->id)->where('status', 'Submitted')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]))->count(),
                'total_earned' => Task::where('assignee_id', $user->id)->where('status', 'Completed')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]))->sum('reward_coins') ?? 0,
            ];
        }

        $stats = [
            'digital' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0],
            'email' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0, 'sent' => 0],
            'internal' => ['total' => 0, 'completed' => 0, 'progress' => 0, 'available' => 0],
        ];

        $digitalPlatforms = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Website'];
        $internalPlatforms = ['Internal Design', 'Print Out'];

        $platformCounts = [];
        $platformERData = [];
        Task::query()
            ->select(['id', 'platform', 'status', 'platform_metrics'])
            ->when($start && $end, fn ($query) => $query->whereBetween('created_at', [$start, $end]))
            ->lazyById(500)
            ->each(function (Task $task) use (&$stats, &$platformCounts, &$platformERData, $digitalPlatforms, $internalPlatforms): void {
                $platforms = $this->parsePlatforms($task->platform);
                $status = $task->status;

                $isDigital = count(array_intersect($platforms, $digitalPlatforms)) > 0;
                $isEmail = in_array('Email', $platforms);
                $isInternal = count(array_intersect($platforms, $internalPlatforms)) > 0;

                if ($isDigital) {
                    $stats['digital']['total']++;
                    if ($status === 'Completed') {
                        $stats['digital']['completed']++;
                    } elseif (in_array($status, ['In Progress', 'Submitted'])) {
                        $stats['digital']['progress']++;
                    } elseif ($status === 'Available') {
                        $stats['digital']['available']++;
                    }
                }
                if ($isEmail) {
                    $stats['email']['total']++;
                    if ($status === 'Completed') {
                        $stats['email']['completed']++;
                        $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
                        $stats['email']['sent'] += ($savedMetrics['Email']['sent'] ?? 0);
                    } elseif (in_array($status, ['In Progress', 'Submitted'])) {
                        $stats['email']['progress']++;
                    } elseif ($status === 'Available') {
                        $stats['email']['available']++;
                    }
                }
                if ($isInternal) {
                    $stats['internal']['total']++;
                    if ($status === 'Completed') {
                        $stats['internal']['completed']++;
                    } elseif (in_array($status, ['In Progress', 'Submitted'])) {
                        $stats['internal']['progress']++;
                    } elseif ($status === 'Available') {
                        $stats['internal']['available']++;
                    }
                }

                if ($status === 'Completed') {
                    $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
                    foreach ($platforms as $plat) {
                        if (in_array($plat, $this->socialPlatforms, true)) {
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
            });

        $finalPlatformER = [];
        foreach ($platformERData as $plat => $data) {
            $finalPlatformER[$plat] = $data['views'] > 0 ? round(($data['engagements'] / $data['views']) * 100, 2) : 0;
        }

        $queryForTable = Task::where('status', 'Completed')->when($start && $end, fn ($q) => $q->whereBetween('updated_at', [$start, $end]));
        if ($this->filterPlatform !== 'All') {
            $queryForTable->where('platform', 'like', '%'.$this->filterPlatform.'%');
        }
        $paginatedTasksForMetrics = $queryForTable->latest('updated_at')->paginate(10);

        $visibleMetrics = [];
        foreach ($paginatedTasksForMetrics as $task) {
            $platforms = $this->parsePlatforms($task->platform);
            $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            $taskMetrics = $this->metrics[$task->id] ?? [];
            if (! is_array($taskMetrics)) {
                $taskMetrics = [];
            }

            $visibleTaskMetrics = [];
            foreach ($platforms as $platform) {
                if (in_array($platform, $this->socialPlatforms, true)) {
                    $current = $taskMetrics[$platform] ?? [];
                    if (! is_array($current)) {
                        $current = [];
                    }

                    foreach (['views', 'likes', 'comments'] as $field) {
                        $visibleTaskMetrics[$platform][$field] = $current[$field]
                            ?? $savedMetrics[$platform][$field]
                            ?? 0;
                    }
                } elseif ($platform === 'Email') {
                    $currentEmailMetrics = $taskMetrics['Email'] ?? [];
                    if (! is_array($currentEmailMetrics)) {
                        $currentEmailMetrics = [];
                    }

                    $visibleTaskMetrics['Email']['sent'] = $currentEmailMetrics['sent']
                        ?? $savedMetrics['Email']['sent']
                        ?? 0;
                }
            }

            $visibleMetrics[$task->id] = $visibleTaskMetrics;
            $task->parsed_platforms = $platforms;

            $taskTotalViews = 0;
            $taskTotalEngagements = 0;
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

        $this->metrics = $visibleMetrics;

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
