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
        $this->task = Task::with(['assignee', 'creator'])->findOrFail($id);

        $this->description = $this->task->description;
        $this->caption = $this->task->caption;
        $this->hashtags = $this->task->hashtags;
    }

    public function saveDetails()
    {
        $user = Auth::user();
        
        // Logika Keamanan Bertingkat Sesuai Permintaanmu!
        $isAssignee   = $user->id === $this->task->assignee_id;
        $isCreator    = $user->id === $this->task->creator_id;
        $isSuperAdmin = $user->hasRole('Super Admin');
        $canEditAll   = $user->can('Edit Semua Misi');

        if (!$isAssignee && (!$isCreator && !$isSuperAdmin && !$canEditAll)) {
            session()->flash('error', 'Akses Ditolak! Hanya Pembuat Misi, PIC, atau Super Admin yang boleh mengedit detail ini.');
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
        $taskPlats = is_array($this->task->platform) ? $this->task->platform : (json_decode($this->task->platform, true) ?? []);
        
        return view('livewire.task-detail', [
            'taskPlats' => $taskPlats
        ]);
    }
}