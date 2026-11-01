<?php

namespace App\Livewire;

use App\Models\Task;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class ContentCalendar extends Component
{
    /** Hanya misi dengan platform sosmed atau email yang tampil di kalender. */
    private const CALENDAR_PLATFORMS = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Email'];

    public function render()
    {
        $events = Task::query()
            ->whereNotNull('due_date') // misi tanpa tanggal tayang tidak bisa ditaruh di kalender
            ->get()
            ->filter(function ($task) {
                $taskPlats = is_array($task->platform)
                    ? $task->platform
                    : (json_decode($task->platform, true) ?? []);

                return count(array_intersect($taskPlats, self::CALENDAR_PLATFORMS)) > 0;
            })
            ->map(fn ($task) => [
                'id'     => $task->id,
                'title'  => $task->title,
                'start'  => Carbon::parse($task->due_date)->format('Y-m-d'),
                'allDay' => true,
                'url'    => route('mission.detail', $task->id),
                // Warna tidak lagi ditentukan di sini. Tampilan membaca status ini
                // lalu memberi warna sesuai design system (lihat .ev-* di app.css).
                'extendedProps' => [
                    'status' => $task->status,
                ],
            ])
            ->values();

        return view('livewire.content-calendar', [
            'events' => $events,
        ]);
    }
}