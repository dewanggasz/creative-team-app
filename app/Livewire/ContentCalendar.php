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
        $tasks = Task::all();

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
                'start' => Carbon::parse($task->due_date)->format('Y-m-d'), // Tanggal deadline tayang
                'backgroundColor' => $color,
                'borderColor' => $color,
                'allDay' => true,
                'url' => route('missions') // Kalau diklik pindah ke Mission Board
            ];
        });

        // 3. Kirim data events ke tampilan
        return view('livewire.content-calendar', [
            'events' => $events->toJson() // Harus diubah ke format JSON agar terbaca Javascript
        ]);
    }
}