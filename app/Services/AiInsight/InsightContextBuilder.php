<?php

namespace App\Services\AiInsight;

use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun "bahan bacaan" untuk AI dari database.
 *
 * Prinsipnya: AI hanya sebaik data yang diberikan. Karena itu selain angka
 * misi selesai, AI juga diberi status misi lain (bottleneck), keterlambatan,
 * konten terbaik/terlemah, sebaran kerja anggota, dan pembanding periode
 * sebelumnya supaya klaim "naik/turun" punya dasar.
 */
class InsightContextBuilder
{
    public const SOCIAL = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn'];
    public const DIGITAL = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Website'];
    public const INTERNAL = ['Internal Design', 'Print Out'];
    public const RESET_NOTE = 'Reset otomatis sistem bulanan (Tanggal 3)';

    /**
     * Membaca daftar platform sebuah misi dengan aman.
     * Menangani data lama yang tersimpan sebagai teks biasa (bukan JSON),
     * yang oleh cast 'array' di model Task akan terbaca sebagai null.
     */
    public static function platformsOf(mixed $value): array
    {
        if ($value instanceof Task) {
            $cast = $value->platform;
            if (is_array($cast)) {
                return $cast;
            }
            if (is_string($cast) && trim($cast) !== '') {
                return [trim($cast)];
            }
            $value = $value->getRawOriginal('platform');
        }

        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
            if (is_string($decoded) && trim($decoded) !== '') {
                return [trim($decoded)];
            }

            return [trim($value)];
        }

        return [];
    }

    /**
     * Leaderboard yang SAMA dengan yang tampil di halaman & PDF
     * (koin misi + koin manual), supaya AI tidak menyebut top earner berbeda.
     */
    public function leaderboard(?string $start, ?string $end): Collection
    {
        $range = fn ($q) => $q->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]));

        return User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->withCount(['tasks as completed_tasks' => fn ($q) => $range($q->where('status', 'Completed'))])
            ->withSum(['tasks as task_coins' => fn ($q) => $range($q->where('status', 'Completed'))], 'reward_coins')
            ->withSum(['coinLogs as manual_coins' => fn ($q) => $range($q->where('description', '!=', self::RESET_NOTE))], 'amount')
            ->get()
            ->map(function ($player) {
                $player->period_coins = ($player->task_coins ?? 0) + ($player->manual_coins ?? 0);

                return $player;
            })
            ->filter(fn ($p) => $p->completed_tasks > 0 || $p->period_coins != 0)
            ->sortByDesc('period_coins')
            ->values();
    }

    public function build(?string $start, ?string $end, string $periodLabel): array
    {
        $tasks = $this->tasksBetween($start, $end);
        $current = $this->summarize($tasks);
        $leaders = $this->leaderboard($start, $end);
        $memberCount = User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))->count();
        $productiveMembers = $leaders->where('completed_tasks', '>', 0)->count();

        $context = [
            'periode' => $periodLabel,
            'progres_periode' => $this->periodProgress($start, $end),
            'ringkasan_misi' => $current['ringkasan'],
            'kategori' => $current['kategori'],
            'platform_sosmed' => $current['platform'],
            'email_terkirim' => $current['email_terkirim'],
            'konten_er_tertinggi' => $current['er_tertinggi'],
            'konten_er_terendah' => $current['er_terendah'],
            'misi_terlambat' => $this->overdue($tasks),
            'tim' => [
                'jumlah_anggota' => $memberCount,
                'anggota_yang_menyelesaikan_misi' => $productiveMembers,
                'anggota_belum_menyelesaikan_misi' => max(0, $memberCount - $productiveMembers),
                'koin_dari_misi' => (int) $leaders->sum('task_coins'),
                'koin_manual_bonus_atau_penalti' => (int) $leaders->sum('manual_coins'),
                'peringkat_teratas' => $leaders->take(5)->map(fn ($p) => [
                    'nama' => $p->name,
                    'misi_selesai' => (int) $p->completed_tasks,
                    'koin' => (int) $p->period_coins,
                ])->values()->all(),
            ],
        ];

        if ($start && $end) {
            [$prevStart, $prevEnd] = $this->previousRange($start, $end);
            $previous = $this->summarize($this->tasksBetween($prevStart, $prevEnd));
            $prevLeaders = $this->leaderboard($prevStart, $prevEnd);

            $context['periode_sebelumnya'] = [
                'periode' => Carbon::parse($prevStart)->format('d M Y') . ' s/d ' . Carbon::parse($prevEnd)->format('d M Y'),
                'ringkasan_misi' => $previous['ringkasan'],
                'er_per_platform' => collect($previous['platform'])->map(fn ($p) => $p['er_persen'])->all(),
                'total_koin' => (int) $prevLeaders->sum('period_coins'),
            ];
        } else {
            $context['periode_sebelumnya'] = null;
        }

        return $context;
    }

    // ------------------------------------------------------------------

    private function tasksBetween(?string $start, ?string $end): Collection
    {
        return Task::query()
            ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start, $end]))
            ->get();
    }

    private function summarize(Collection $tasks): array
    {
        $total = $tasks->count();
        $completed = $tasks->where('status', 'Completed')->count();

        $categories = [
            'digital' => ['total' => 0, 'selesai' => 0],
            'email' => ['total' => 0, 'selesai' => 0],
            'internal' => ['total' => 0, 'selesai' => 0],
        ];
        $platforms = [];
        $contents = [];
        $emailSent = 0;

        foreach ($tasks as $task) {
            $plats = self::platformsOf($task);
            $done = $task->status === 'Completed';

            $flags = [
                'digital' => count(array_intersect($plats, self::DIGITAL)) > 0,
                'email' => in_array('Email', $plats, true),
                'internal' => count(array_intersect($plats, self::INTERNAL)) > 0,
            ];
            foreach ($flags as $key => $isMember) {
                if ($isMember) {
                    $categories[$key]['total']++;
                    if ($done) {
                        $categories[$key]['selesai']++;
                    }
                }
            }

            if (! $done) {
                continue;
            }

            $metrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            $emailSent += (int) ($metrics['Email']['sent'] ?? 0);

            foreach (array_intersect($plats, self::SOCIAL) as $plat) {
                $views = (int) ($metrics[$plat]['views'] ?? 0);
                $likes = (int) ($metrics[$plat]['likes'] ?? 0);
                $comments = (int) ($metrics[$plat]['comments'] ?? 0);

                $platforms[$plat] ??= ['konten' => 0, 'tanpa_metrik' => 0, 'views' => 0, 'likes' => 0, 'comments' => 0];
                $platforms[$plat]['konten']++;

                if ($views === 0) {
                    $platforms[$plat]['tanpa_metrik']++;
                    continue;
                }

                $platforms[$plat]['views'] += $views;
                $platforms[$plat]['likes'] += $likes;
                $platforms[$plat]['comments'] += $comments;

                $contents[] = [
                    'judul' => (string) $task->title,
                    'platform' => $plat,
                    'views' => $views,
                    'er_persen' => round(($likes + $comments) / $views * 100, 2),
                ];
            }
        }

        foreach ($platforms as $plat => $data) {
            $platforms[$plat]['er_persen'] = $data['views'] > 0
                ? round(($data['likes'] + $data['comments']) / $data['views'] * 100, 2)
                : null; // null = belum ada data, bukan 0%
        }

        $sorted = collect($contents)->sortByDesc('er_persen')->values();
        $count = $sorted->count();

        return [
            'ringkasan' => [
                'total' => $total,
                'per_status' => $tasks->countBy(fn ($t) => $t->status ?: 'Tanpa status')->all(),
                'tingkat_penyelesaian_persen' => $total > 0 ? round($completed / $total * 100, 1) : 0,
            ],
            'kategori' => $categories,
            'platform' => $platforms,
            'email_terkirim' => $emailSent,
            'er_tertinggi' => $sorted->take(3)->all(),
            'er_terendah' => $count > 3 ? $sorted->reverse()->take(min(3, $count - 3))->values()->all() : [],
        ];
    }

    private function overdue(Collection $tasks): array
    {
        $now = now();

        $late = $tasks
            ->filter(fn ($t) => $t->status !== 'Completed' && $t->due_date && Carbon::parse($t->due_date)->lt($now))
            ->map(fn ($t) => [
                'judul' => (string) $t->title,
                'status' => $t->status,
                'terlambat_hari' => (int) Carbon::parse($t->due_date)->startOfDay()->diffInDays($now->copy()->startOfDay()),
            ])
            ->sortByDesc('terlambat_hari')
            ->values();

        return ['jumlah' => $late->count(), 'contoh' => $late->take(5)->all()];
    }

    /** Jika periode masih berjalan, AI perlu tahu agar tidak salah membandingkan. */
    private function periodProgress(?string $start, ?string $end): ?string
    {
        if (! $start || ! $end) {
            return null;
        }

        $s = Carbon::parse($start)->startOfDay();
        $e = Carbon::parse($end)->startOfDay();
        $today = now()->startOfDay();
        $totalDays = (int) round($s->diffInDays($e)) + 1;

        if ($today->lt($s) || $today->gt($e)) {
            return "Periode sudah selesai ({$totalDays} hari)";
        }

        $passed = (int) round($s->diffInDays($today)) + 1;

        return "Periode masih berjalan: hari ke-{$passed} dari {$totalDays} hari";
    }

    /** Bulan penuh dibandingkan dengan bulan sebelumnya; selain itu, rentang dengan panjang sama tepat sebelumnya. */
    private function previousRange(string $start, string $end): array
    {
        $s = Carbon::parse($start)->startOfDay();
        $e = Carbon::parse($end)->startOfDay();

        if ($s->isSameDay($s->copy()->startOfMonth()) && $e->isSameDay($s->copy()->endOfMonth())) {
            $prevStart = $s->copy()->subMonthNoOverflow()->startOfMonth();
            $prevEnd = $prevStart->copy()->endOfMonth();
        } else {
            $days = (int) round($s->diffInDays($e)) + 1;
            $prevEnd = $s->copy()->subDay()->endOfDay();
            $prevStart = $s->copy()->subDays($days)->startOfDay();
        }

        return [$prevStart->format('Y-m-d 00:00:00'), $prevEnd->format('Y-m-d 23:59:59')];
    }
}