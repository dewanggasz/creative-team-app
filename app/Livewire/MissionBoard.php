<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use App\Models\Task;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Notification;
use App\Notifications\NewMissionNotification;
use Carbon\Carbon;

#[Layout('layouts.admin')]
class MissionBoard extends Component
{
    use WithFileUploads;

    public $title = '';
    public $platform = 'Instagram';
    public $due_date = '';
    public $file;

    // FUNGSI 1: Untuk Memproses Form Input
    public function createMission()
    {
        $this->validate([
            'title' => 'required|min:3',
            'platform' => 'required',
            'due_date' => 'required|date',
            'file' => 'nullable|file|max:10240', 
        ]);

        $filePath = null;

        // Logika Upload ke Google Drive
        if ($this->file) {
            try {
                $folderBulan = Carbon::now()->format('F-Y');
                $namaFolder = $folderBulan . '/' . $this->platform . '-' . \Str::slug($this->title);
                $filePath = $this->file->storeAs($namaFolder, $this->file->getClientOriginalName(), 'google');
            } catch (\Exception $e) {
                $filePath = 'upload_failed_google_drive_not_configured';
            }
        }

        // Simpan Data ke Database
        $newTask = Task::create([
            'title' => $this->title,
            'platform' => $this->platform,
            'due_date' => $this->due_date,
            'status' => 'Draft',
            'file_path' => $filePath,
        ]);

        // Kirim Notifikasi ke Telegram
        try {
            if (env('TELEGRAM_BOT_TOKEN') && env('TELEGRAM_CHAT_ID')) {
                Notification::route('telegram', env('TELEGRAM_CHAT_ID'))
                            ->notify(new NewMissionNotification($newTask));
            }
        } catch (\Exception $e) {
            // Abaikan jika error (bot belum disetting)
        }

        // Kosongkan isian form dan tampilkan pesan sukses
        $this->reset(['title', 'due_date', 'file']);
        session()->flash('message', 'Misi Baru Berhasil Dibuat! 🚀');
    }

    // FUNGSI 2: Untuk Menampilkan Halaman (Ini yang tadi kelupaan!)
    public function render()
    {
        // Ambil semua data tugas dari database, diurutkan dari yang terbaru
        $tasks = Task::latest()->get();

        return view('livewire.mission-board', [
            'tasks' => $tasks
        ]);
    }
}