<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Task;
use Carbon\Carbon;

#[Layout('layouts.admin')]
class ContentCalendar extends Component
{
    public function render()
    {
        // 1. Ambil semua misi
        $allTasks = Task::all();

        // 1.5 FILTER CERDAS: Hanya ambil misi yang mengandung Sosmed atau Email
        $allowedPlatforms = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn', 'Email'];
        
        $tasks = $allTasks->filter(function ($task) use ($allowedPlatforms) {
            $taskPlats = is_array($task->platform) ? $task->platform : (json_decode($task->platform, true) ?? []);
            // Cek apakah platform tugas ini ada yang cocok dengan allowedPlatforms
            return count(array_intersect($taskPlats, $allowedPlatforms)) > 0;
        });

        // 2. Ubah format datanya agar cocok dengan FullCalendar.js
        $events = $tasks->map(function ($task) {
            
            // Menentukan warna kotak kalender berdasarkan status
            $color = '#3b82f6'; // Biru (Available)
            
            if ($task->status === 'In Progress') {
                $color = '#f59e0b'; // Oranye
            } elseif ($task->status === 'Submitted') {
                $color = '#eab308'; // Kuning
            } elseif ($task->status === 'Completed') {
                $color = '#22c55e'; // Hijau
            }

            return [
                'id' => $task->id,
                'title' => $task->title,
                'start' => \Carbon\Carbon::parse($task->due_date)->format('Y-m-d'), // Tanggal deadline tayang
                'backgroundColor' => $color,
                'borderColor' => $color,
                'allDay' => true,
                'url' => route('mission.detail', $task->id) // Kita arahkan ke halaman Detail Baru!
            ];
        })->values(); // <-- TAMBAHKAN KODE ->values() DI SINI UNTUK MERESET URUTAN ARRAY

        // 3. Kirim data events ke tampilan
        return view('livewire.content-calendar', [
            'events' => $events // <-- HAPUS ->toJson() DI SINI
        ]);
    }
}