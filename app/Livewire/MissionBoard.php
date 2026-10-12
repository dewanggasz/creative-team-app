<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use App\Notifications\NewMissionNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

#[Layout('layouts.admin')]
class MissionBoard extends Component
{
    use WithFileUploads, WithPagination;

    // --- PROPERTI FILTER & TAMPILAN (BARU) ---
    public $viewType = 'list'; // 'list' atau 'grid'
    public $filterStatus = 'all'; // 'all', 'Available', 'In Progress', 'Submitted', 'Completed'
    public $sortDeadline = 'asc'; // 'asc' (tercepat), 'desc' (terlama)

    // --- PROPERTI FORM & MODAL ASLI ---
    public $title = '';
    public $platform = []; 
    public $due_date = '';
    public $reward_coins = 50;
    public $rawFiles = []; 

    public $showSubmitModal = false;
    public $selectedTaskId = null;
    public $selectedTaskPlatforms = []; 
    public $submissionNotes = '';
    public $submissionFiles = []; 
    public $email_sent = ''; 

    public $showRevisionModal = false;
    public $revisionNotes = '';

    // --- LOGIKA RESET PAGINASI SAAT FILTER BERUBAH ---
    public function updatingFilterStatus() { $this->resetPage(); }
    public function updatingSortDeadline() { $this->resetPage(); }
    public function updatingViewType() { $this->resetPage(); }

    public function createMission()
    {
        $this->validate([
            'title' => 'required|min:3',
            'platform' => 'required|array|min:1', 
            'due_date' => 'required|date',
            'reward_coins' => 'required|numeric|min:10',
            'rawFiles.*' => 'nullable|file|max:20480', // Maks 20MB per file mentahan
        ]);

        $uploadedData = [];

        // Upload ke G-Drive & Simpan Path + URL (Optimasi & Auto-Delete)
        if (!empty($this->rawFiles)) {
            foreach ($this->rawFiles as $file) {
                try {
                    $folderBulan = \Carbon\Carbon::now()->format('F-Y');
                    $platformFolder = count($this->platform) > 0 ? $this->platform[0] : 'General';
                    $namaFolder = 'Mentahan/' . $folderBulan . '/' . $platformFolder . '-' . Str::slug($this->title);
                    
                    $path = $file->store($namaFolder, 'google'); 
                    $url = Storage::disk('google')->url($path);
                    
                    // Simpan sebagai array (path untuk menghapus, url untuk didownload cepat)
                    $uploadedData[] = [
                        'path' => $path,
                        'url' => $url
                    ]; 
                } catch (\Exception $e) {
                    $this->addError('rawFiles', 'Gagal kirim ke Google Drive. Cek kredensial .env!');
                    return; 
                }
            }
        }

        $newTask = Task::create([
            'title' => $this->title,
            'platform' => $this->platform,
            'due_date' => $this->due_date,
            'reward_coins' => $this->reward_coins,
            'status' => 'Available',
            'file_path' => $uploadedData, 
        ]);

        try {
            if (env('TELEGRAM_BOT_TOKEN') && env('TELEGRAM_CHAT_ID')) {
                Notification::route('telegram', env('TELEGRAM_CHAT_ID'))
                            ->notify(new NewMissionNotification($newTask));
            }
        } catch (\Exception $e) {}

        $this->reset(['title', 'platform', 'due_date', 'reward_coins', 'rawFiles']);
        $this->resetPage(); // Reset paginasi ke halaman pertama
        session()->flash('message', 'Misi Baru & File Mentahan Sukses Mendarat di G-Drive! 🚀');
    }

    public function takeMission($taskId)
    {
        $task = Task::findOrFail($taskId);
        if ($task->status === 'Available') {
            $task->update(['assignee_id' => Auth::id(), 'status' => 'In Progress', 'revision_notes' => null]);
            session()->flash('message', 'Misi Berhasil Diambil! Selamat Mengerjakan! 🎮');
        }
    }

    public function openSubmitModal($taskId)
    {
        $this->selectedTaskId = $taskId;
        $task = Task::findOrFail($taskId);
        
        $this->selectedTaskPlatforms = is_array($task->platform) ? $task->platform : (json_decode($task->platform, true) ?? []);
        $this->submissionNotes = $task->submission_notes ?? '';
        
        $savedMetrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
        $this->email_sent = $savedMetrics['Email']['sent'] ?? '';
        
        $this->showSubmitModal = true;
    }

    public function closeSubmitModal()
    {
        $this->showSubmitModal = false;
        $this->selectedTaskId = null;
        $this->submissionNotes = '';
        $this->email_sent = '';
        $this->submissionFiles = []; 
        $this->resetErrorBag();
    }

    public function submitMission()
    {
        $this->validate([
            'submissionFiles' => 'required|array|min:1',
            'submissionFiles.*' => 'file|max:51200', // Maks 50MB per file hasil
            'submissionNotes' => 'nullable|string',
            'email_sent' => 'nullable|numeric'
        ], [
            'submissionFiles.required' => 'Wajib upload minimal 1 file hasil karyamu!'
        ]);

        $task = Task::findOrFail($this->selectedTaskId);

        if ($task->assignee_id === Auth::id() && $task->status === 'In Progress') {
            
            $uploadedData = is_array($task->submission_file_path) ? $task->submission_file_path : [];

            // Upload Hasil Karyawan ke G-Drive
            foreach ($this->submissionFiles as $file) {
                try {
                    $path = $file->store('Hasil_Kerja/' . $task->assignee->name, 'google');
                    $url = Storage::disk('google')->url($path);
                    
                    // Simpan Path & URL
                    $uploadedData[] = [
                        'path' => $path,
                        'url' => $url
                    ];
                } catch (\Exception $e) {
                    $this->addError('submissionFiles', 'Gagal kirim ke Google Drive: ' . $e->getMessage());
                    return;
                }
            }

            $metrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            if (in_array('Email', $this->selectedTaskPlatforms)) {
                $metrics['Email'] = ['sent' => (int) $this->email_sent];
            }

            $task->update([
                'submission_url' => null,
                'submission_file_path' => $uploadedData,
                'submission_notes' => $this->submissionNotes,
                'platform_metrics' => $metrics,
                'status' => 'Submitted'
            ]);

            $this->closeSubmitModal();
            session()->flash('message', 'Kerja Bagus! Hasil karya & Laporan sudah terbang ke G-Drive Bos. ⏳');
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
        $this->validate(['revisionNotes' => 'required|min:5']);
        $task = Task::findOrFail($this->selectedTaskId);

        if ($task->status === 'Submitted') {
            $task->update(['status' => 'In Progress', 'revision_notes' => $this->revisionNotes]);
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
        if (!Auth::user()->hasRole('Super Admin')) abort(403);
        $task = Task::findOrFail($taskId);

        // 1. Eksekusi Hapus File Mentahan dari G-Drive (Berdasarkan 'path')
        if (is_array($task->file_path)) {
            foreach ($task->file_path as $file) {
                // Backward compatibility (mendukung data lama)
                $path = is_array($file) ? ($file['path'] ?? null) : (str_starts_with($file, 'Mentahan/') ? $file : null);
                if ($path) {
                    try { Storage::disk('google')->delete($path); } catch (\Exception $e) {} // Abaikan jika error
                }
            }
        }

        // 2. Eksekusi Hapus Hasil Kerja Karyawan dari G-Drive (Berdasarkan 'path')
        if (is_array($task->submission_file_path)) {
            foreach ($task->submission_file_path as $file) {
                $path = is_array($file) ? ($file['path'] ?? null) : (str_starts_with($file, 'Hasil_Kerja/') ? $file : null);
                if ($path) {
                    try { Storage::disk('google')->delete($path); } catch (\Exception $e) {}
                }
            }
        }

        // 3. Hapus Misi dari Database
        $task->delete();
        session()->flash('message', 'Misi dihapus, dan semua filenya SUDAH DIBERSIHKAN dari Google Drive! 🗑️');
    }

    public function render()
    {
        $query = Task::with('assignee');

        // Filter Berdasarkan Status
        if ($this->filterStatus !== 'all') {
            $query->where('status', $this->filterStatus);
        }

        // Sortir Berdasarkan Deadline
        if ($this->sortDeadline === 'asc') {
            $query->orderBy('due_date', 'asc'); // Tercepat
        } elseif ($this->sortDeadline === 'desc') {
            $query->orderBy('due_date', 'desc'); // Terlama
        } else {
            $query->latest();
        }

        $tasks = $query->paginate(10);
        
        return view('livewire.mission-board', ['tasks' => $tasks]);
    }
}