<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;

#[Layout('layouts.admin')]
class TaskDetail extends Component
{
    public Task $task;
    
    // Variabel Form untuk Copywriting
    public $description;
    public $caption;
    public $hashtags;

    public function mount($id)
    {
        // Cari tugas berdasarkan ID yang ada di URL, kalau tidak ada, munculkan 404
        $this->task = Task::with('assignee')->findOrFail($id);

        // Isi form dengan data yang sudah ada di database
        $this->description = $this->task->description;
        $this->caption = $this->task->caption;
        $this->hashtags = $this->task->hashtags;
    }

    public function saveDetails()
    {
        // Yang boleh mengedit hanya Staf yang mengerjakan (PIC) atau Super Admin
        $isPic = Auth::id() === $this->task->assignee_id;
        $isAdmin = Auth::user()->hasRole('Super Admin');

        if (!$isPic && !$isAdmin) {
            session()->flash('error', 'Kamu tidak memiliki akses untuk mengubah detail misi ini!');
            return;
        }

        $this->task->update([
            'description' => $this->description,
            'caption' => $this->caption,
            'hashtags' => $this->hashtags,
        ]);

        session()->flash('message', 'Detail Konten & Copywriting Berhasil Disimpan! 💾');
    }

    public function render()
    {
        // Mengubah string platform jadi Array agar mudah di-looping
        $taskPlats = is_array($this->task->platform) ? $this->task->platform : (json_decode($this->task->platform, true) ?? []);
        
        return view('livewire.task-detail', [
            'taskPlats' => $taskPlats
        ]);
    }
}