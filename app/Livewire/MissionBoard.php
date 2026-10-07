<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout; // Untuk mengatur Master Layout
use App\Models\Task; // Memanggil Model Task yang tadi kita buat

#[Layout('layouts.admin')]
class MissionBoard extends Component
{
    public $title = '';
    public $platform = 'Instagram';
    public $due_date = '';

    public function createMission()
    {
        // 1. Validasi Input
        $this->validate([
            'title' => 'required|min:3',
            'platform' => 'required',
            'due_date' => 'required|date',
        ]);

        // 2. Simpan ke Database
        Task::create([
            'title' => $this->title,
            'platform' => $this->platform,
            'due_date' => $this->due_date,
            'status' => 'Draft', // Status default awal
            // 'assignee_id' => null, (sementara kita biarkan null dulu)
        ]);

        // 3. Kosongkan isian form setelah sukses
        $this->reset(['title', 'due_date']);
        
        // 4. Kirim pesan notifikasi sukses
        session()->flash('message', 'Misi Baru Berhasil Ditambahkan! 🌟');
    }

    public function render()
    {
        // Ambil semua tugas, urutkan dari tenggat waktu terdekat
        $tasks = Task::orderBy('due_date', 'asc')->get();
        
        return view('livewire.mission-board', [
            'tasks' => $tasks
        ]);
    }
}