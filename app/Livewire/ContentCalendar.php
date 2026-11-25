<?php

namespace App\Livewire;

use App\Models\Task;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class ContentCalendar extends Component
{
    public function render()
    {
        // Semua misi tampil di kalender, apa pun platformnya (sosmed, email,
        // website, desain internal, print out). Satu-satunya syarat: punya
        // tanggal, karena misi tanpa tanggal tidak bisa ditaruh di kalender.
        $events = Task::query()
            ->whereNotNull('due_date')
            ->get()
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