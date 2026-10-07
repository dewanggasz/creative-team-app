<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads; // <-- Wajib untuk fitur upload file
use App\Models\Task;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

#[Layout('layouts.admin')]
class MissionBoard extends Component
{
    use WithFileUploads; // <-- Aktifkan kemampuan upload

    public $title = '';
    public $platform = 'Instagram';
    public $due_date = '';
    public $file; // <-- Variabel penampung file

    public function createMission()
    {
        // 1. Validasi Input Dasar & File (Opsional, max 10MB)
        $this->validate([
            'title' => 'required|min:3',
            'platform' => 'required',
            'due_date' => 'required|date',
            'file' => 'nullable|file|max:10240', 
        ]);

        $filePath = null;

        // 2. Logika Upload ke Google Drive (Dibungkus Try-Catch agar tidak hancur jika error)
        if ($this->file) {
            try {
                // Membuat struktur folder otomatis: "Bulan-Tahun/Platform-Judul"
                $folderBulan = Carbon::now()->format('F-Y');
                $namaFolder = $folderBulan . '/' . $this->platform . '-' . \Str::slug($this->title);
                
                // Simpan ke disk 'google' yang sudah kita buat
                $filePath = $this->file->storeAs($namaFolder, $this->file->getClientOriginalName(), 'google');
            } catch (\Exception $e) {
                // Jika Google Drive belum disetting, kita abaikan uploadnya
                $filePath = 'upload_failed_google_drive_not_configured';
            }
        }

        // 3. Simpan Data ke Database
        Task::create([
            'title' => $this->title,
            'platform' => $this->platform,
            'due_date' => $this->due_date,
            'status' => 'Draft',
            'file_path' => $filePath, // Simpan alamat file
        ]);

        // 4. Kosongkan isian form
        $this->reset(['title', 'due_date', 'file']);
        
        // 5. Beri Notifikasi berdasarkan status file
        if ($filePath === 'upload_failed_google_drive_not_configured') {
            session()->flash('warning', 'Misi ditambahkan, tapi File Gagal Diupload (Cek Kunci Google Drive di .env) ⚠️');
        } else {
            session()->flash('message', 'Misi & Aset Berhasil Disimpan ke Google Drive! 🌟');
        }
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