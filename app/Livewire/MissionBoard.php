<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use App\Notifications\NewMissionNotification;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

#[Layout('layouts.admin')]
class MissionBoard extends Component
{
    use WithFileUploads;

    // Variabel Form Tambah Misi
    public $title = '';
    public $platform = []; // Menyimpan banyak pilihan platform
    public $due_date = '';
    public $reward_coins = 50;
    public $file;

    // Variabel Form Submit Hasil Pekerjaan
    public $showSubmitModal = false;
    public $selectedTaskId = null;
    public $submissionUrl = '';
    public $submissionNotes = ''; // <-- Tambahan variabel baru

    // Variabel Form Catatan Revisi (Khusus Bos)
    public $showRevisionModal = false;
    public $revisionNotes = '';

    public function createMission()
    {
        $this->validate([
            'title' => 'required|min:3',
            'platform' => 'required|array|min:1', // Wajib minimal 1 pilihan
            'due_date' => 'required|date',
            'reward_coins' => 'required|numeric|min:10',
            'file' => 'nullable|file|max:10240', 
        ]);

        $filePath = null;

        if ($this->file) {
            try {
                $folderBulan = Carbon::now()->format('F-Y');
                $platformFolder = count($this->platform) > 0 ? $this->platform[0] : 'General';
                $namaFolder = $folderBulan . '/' . $platformFolder . '-' . \Str::slug($this->title);
                
                $filePath = $this->file->store($namaFolder, 'google');
            } catch (\Exception $e) {
                $filePath = 'upload_failed_google_drive_not_configured';
            }
        }

        $newTask = Task::create([
            'title' => $this->title,
            'platform' => $this->platform, // Menyimpan array
            'due_date' => $this->due_date,
            'reward_coins' => $this->reward_coins,
            'status' => 'Available',
            'file_path' => $filePath,
        ]);

        try {
            if (env('TELEGRAM_BOT_TOKEN') && env('TELEGRAM_CHAT_ID')) {
                Notification::route('telegram', env('TELEGRAM_CHAT_ID'))
                            ->notify(new NewMissionNotification($newTask));
            }
        } catch (\Exception $e) {}

        $this->reset(['title', 'platform', 'due_date', 'reward_coins', 'file']);
        session()->flash('message', 'Misi Baru Berhasil Dijatuhkan! 🚀');
    }

    public function takeMission($taskId)
    {
        $task = Task::findOrFail($taskId);
        
        if ($task->status === 'Available') {
            $task->update([
                'assignee_id' => Auth::id(),
                'status' => 'In Progress', 
                'revision_notes' => null 
            ]);
            session()->flash('message', 'Misi Berhasil Diambil! Selamat Mengerjakan! 🎮');
        }
    }

    public function openSubmitModal($taskId)
    {
        $this->selectedTaskId = $taskId;
        $task = Task::findOrFail($taskId);
        
        // Mengisi form dengan data sebelumnya jika staf sedang merevisi ulang
        $this->submissionUrl = $task->submission_url ?? '';
        $this->submissionNotes = $task->submission_notes ?? '';
        
        $this->showSubmitModal = true;
    }

    public function closeSubmitModal()
    {
        $this->showSubmitModal = false;
        $this->selectedTaskId = null;
        $this->submissionUrl = '';
        $this->submissionNotes = ''; // <-- Reset variabel
        $this->resetErrorBag();
    }

    public function submitMission()
    {
        $this->validate([
            'submissionUrl' => 'required|url',
            'submissionNotes' => 'nullable|string' // <-- Validasi opsional
        ], [
            'submissionUrl.required' => 'Link hasil kerjamu tidak boleh kosong!',
            'submissionUrl.url' => 'Format link tidak valid (harus diawali http/https).'
        ]);

        $task = Task::findOrFail($this->selectedTaskId);

        if ($task->assignee_id === Auth::id() && $task->status === 'In Progress') {
            $task->update([
                'submission_url' => $this->submissionUrl,
                'submission_notes' => $this->submissionNotes, // <-- Simpan catatan staf
                'status' => 'Submitted'
            ]);

            $this->closeSubmitModal();
            session()->flash('message', 'Kerja Bagus! Misi berhasil disubmit, menunggu review Commander. ⏳');
        }
    }

    public function openRevisionModal($taskId)
    {
        $this->selectedTaskId = $taskId;
        $this->showRevisionModal = true;
    }

    public function closeRevisionModal()
    {
        $this->showRevisionModal = false;
        $this->selectedTaskId = null;
        $this->revisionNotes = '';
    }

    public function requestRevision()
    {
        if (!Auth::user()->hasRole('Super Admin')) abort(403);

        $this->validate([
            'revisionNotes' => 'required|min:5'
        ], [
            'revisionNotes.required' => 'Catatan revisi tidak boleh kosong!'
        ]);

        $task = Task::findOrFail($this->selectedTaskId);

        if ($task->status === 'Submitted') {
            $task->update([
                'status' => 'In Progress',
                'revision_notes' => $this->revisionNotes
            ]);

            $this->closeRevisionModal();
            session()->flash('message', 'Misi dikembalikan ke staf untuk direvisi! 📝');
        }
    }

    public function approveMission($taskId)
    {
        if (!Auth::user()->hasRole('Super Admin')) abort(403);

        $task = Task::findOrFail($taskId);

        if ($task->status === 'Submitted') {
            $task->update(['status' => 'Completed']);

            $player = User::find($task->assignee_id);
            if ($player) {
                $player->coins += $task->reward_coins;
                $player->save();
            }

            session()->flash('message', 'Misi Disetujui! Koin hadiah dikirim. 💰✅');
        }
    }

    public function deleteMission($taskId)
    {
        // Pastikan hanya Super Admin yang bisa menghapus
        if (!Auth::user()->hasRole('Super Admin')) abort(403);

        $task = Task::findOrFail($taskId);
        $task->delete();

        session()->flash('message', 'Misi berhasil dihapus selamanya! 🗑️');
    }

    public function render()
    {
        $tasks = Task::with('assignee')->latest()->get();
        return view('livewire.mission-board', ['tasks' => $tasks]);
    }
}