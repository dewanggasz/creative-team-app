<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use App\Notifications\NewMissionNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http; 

#[Layout('layouts.admin')]
class MissionBoard extends Component
{
    use WithFileUploads, WithPagination;

    public $viewType = 'list';
    public $filterStatus = 'all';
    public $sortDeadline = 'asc';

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

    public function updatingFilterStatus() { $this->resetPage(); }
    public function updatingSortDeadline() { $this->resetPage(); }
    public function updatingViewType() { $this->resetPage(); }

    public function createMission()
    {
        if (!Auth::user()->hasRole('Super Admin') && !Auth::user()->can('Buat Misi')) {
            abort(403, 'Akses Ditolak: Kamu tidak memiliki izin untuk membuat misi.');
        }

        $this->validate([
            'title' => 'required|min:3',
            'platform' => 'required|array|min:1', 
            'due_date' => 'required|date',
            'reward_coins' => 'required|numeric|min:10',
            'rawFiles.*' => 'nullable|file|max:20480',
        ]);

        // 1. Buat Task-nya terlebih dahulu agar kita bisa menyimpan ID foldernya nanti
        $newTask = Task::create([
            'title' => $this->title,
            'platform' => $this->platform,
            'due_date' => $this->due_date,
            'reward_coins' => $this->reward_coins,
            'status' => 'Available',
            'file_path' => [], 
            'creator_id' => Auth::id(), 
        ]);

        $metrics = [];
        $rawFolderId = null;
        $resultFolderId = null;

        // --- MENENTUKAN KATEGORI UTAMA (KECERDASAN BUATAN) ---
        $kategoriFolder = 'Lainnya';
        $sosmed = ['Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter', 'LinkedIn'];
        
        if (count(array_intersect($this->platform, $sosmed)) > 0) {
            $kategoriFolder = 'Social Media';
        } elseif (in_array('Email', $this->platform) || in_array('Website', $this->platform)) {
            $kategoriFolder = 'Digital & Web';
        } elseif (in_array('Internal Design', $this->platform) || in_array('Print Out', $this->platform)) {
            $kategoriFolder = 'Internal & Print';
        }

        // 2. Buat Struktur Folder Dinamis di Google Drive
        try {
            $rootFolderId = env('GOOGLE_DRIVE_FOLDER_ID');
            
            // A. Cari/Buat Folder Tahun (Misal: 2026)
            $tahunFolderId = $this->cariAtauBuatFolder(date('Y'), $rootFolderId);
            
            // B. Cari/Buat Folder Bulan (Misal: 10 - October)
            $bulanFolderId = $this->cariAtauBuatFolder(date('m - F'), $tahunFolderId);
            
            // C. Cari/Buat Folder Kategori (Misal: Social Media)
            $katFolderId = $this->cariAtauBuatFolder($kategoriFolder, $bulanFolderId);
            
            // D. Buat Folder Utama Misi (Selalu buat baru agar rapi)
            $mainFolderId = $this->buatFolderDrive("[Misi] {$this->title}", $katFolderId);
            
            if ($mainFolderId) {
                // Buat 2 Sub-folder di dalamnya
                $rawFolderId = $this->buatFolderDrive("Bahan Mentahan", $mainFolderId);
                $resultFolderId = $this->buatFolderDrive("Hasil Karya", $mainFolderId);
                
                $metrics['gdrive_main_folder'] = $mainFolderId;
                $metrics['gdrive_raw_folder'] = $rawFolderId;
                $metrics['gdrive_result_folder'] = $resultFolderId;
            }
        } catch (\Exception $e) {}

        // 3. Upload File Mentahan (Jika ada) langsung ke sub-folder "Bahan Mentahan"
        $uploadedData = [];
        if (!empty($this->rawFiles)) {
            foreach ($this->rawFiles as $file) {
                try {
                    $namaFileAsli = $file->getClientOriginalName();
                    $namaBaru = "[Mentahan] {$this->title} - {$namaFileAsli}";
                    
                    // Gunakan sub-folder khusus, jika gagal buat folder gunakan root folder
                    $targetFolder = $rawFolderId ?? env('GOOGLE_DRIVE_FOLDER_ID');
                    $hasilUpload = $this->uploadLangsungKeDrive($file, $namaBaru, $targetFolder);
                    
                    $uploadedData[] = [
                        'path' => $hasilUpload['id'], 
                        'url' => $hasilUpload['url']
                    ]; 
                } catch (\Exception $e) {
                    $this->addError('rawFiles', 'Gagal Bypass ke Google Drive: ' . $e->getMessage());
                    $newTask->delete(); // Hapus misi jika gagal upload agar tidak menggantung
                    return; 
                }
            }
        }

        // 4. Update task dengan file dan folder ID yang baru terbentuk
        $newTask->update([
            'file_path' => $uploadedData,
            'platform_metrics' => $metrics
        ]);

        // MENGIRIM NOTIFIKASI TELEGRAM DENGAN LINK DINAMIS (ROUTE) & MENYIMPAN MESSAGE ID
        try {
            $telegramToken = env('TELEGRAM_BOT_TOKEN');
            $telegramChatId = env('TELEGRAM_CHAT_ID');
            
            if ($telegramToken && $telegramChatId) {
                $detailUrl = route('mission.detail', $newTask->id);
                
                $isiPesan = "🚨 *NEW MISSION UNLOCKED!* 🚨\n\n"
                          . "Bos baru saja menjatuhkan misi baru:\n\n"
                          . "📌 *Judul:* {$this->title}\n"
                          . "📅 *Deadline:* " . \Carbon\Carbon::parse($this->due_date)->format('d M Y') . "\n"
                          . "🪙 *Reward:* {$this->reward_coins} Koin\n\n";

                if (count($uploadedData) > 0) {
                    $isiPesan .= "📁 *Bahan Mentahan:*\n";
                    foreach ($uploadedData as $index => $file) {
                        $isiPesan .= "▫️ [Buka File " . ($index + 1) . "](" . $file['url'] . ")\n";
                    }
                    $isiPesan .= "\n";
                }

                $isiPesan .= "Ayo segera buka web Crew HQ dan ambil misinya! 🏃‍♂️💨\n\n";
                $isiPesan .= "👉 [Klik di Sini untuk Lihat & Ambil Misi]({$detailUrl})";

                $response = \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->timeout(30)
                    ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                        'chat_id'      => $telegramChatId,
                        'text'         => $isiPesan,
                        'parse_mode'   => 'Markdown',
                        'disable_web_page_preview' => true,
                    ]);

                // Simpan ID Pesan Telegram untuk dihapus nanti
                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['result']['message_id'])) {
                        $metrics = $newTask->platform_metrics ?? [];
                        $metrics['telegram_message_id'] = $data['result']['message_id'];
                        $newTask->update(['platform_metrics' => $metrics]);
                    }
                }
            }
        } catch (\Exception $e) {}

        $this->reset(['title', 'platform', 'due_date', 'reward_coins', 'rawFiles']);
        $this->resetPage();
        session()->flash('message', 'Misi Baru & File Mentahan Sukses Mendarat di G-Drive! 🚀');
    }

    public function takeMission($taskId)
    {
        $executiveRoles = ['Super Admin', 'Manager', 'HR', 'GA', 'Supervisor', 'Trainer', 'Finance', 'IT'];
        
        if (Auth::user()->hasAnyRole($executiveRoles) && !Auth::user()->can('Ambil Misi')) {
            session()->flash('error', 'Jabatan kamu tidak ditugaskan untuk mengerjakan misi! 🛑');
            return;
        }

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
            'submissionFiles.*' => 'file|max:51200',
            'submissionNotes' => 'nullable|string',
            'email_sent' => 'nullable|numeric'
        ], [
            'submissionFiles.required' => 'Wajib upload minimal 1 file hasil karyamu!'
        ]);

        $task = Task::findOrFail($this->selectedTaskId);

        if ($task->assignee_id === Auth::id() && $task->status === 'In Progress') {
            
            $uploadedData = is_array($task->submission_file_path) ? $task->submission_file_path : [];
            $metrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            
            // Ambil ID sub-folder 'Hasil Karya', jika tidak ada kembali ke folder utama root
            $targetFolder = $metrics['gdrive_result_folder'] ?? env('GOOGLE_DRIVE_FOLDER_ID');

            foreach ($this->submissionFiles as $file) {
                try {
                    $namaFileAsli = $file->getClientOriginalName();
                    $namaBaru = "[Hasil] {$task->title} (oleh {$task->assignee->name}) - {$namaFileAsli}";
                    
                    // Mendaratkan file tepat ke sub-folder "Hasil Karya"
                    $hasilUpload = $this->uploadLangsungKeDrive($file, $namaBaru, $targetFolder);
                    
                    $uploadedData[] = [
                        'path' => $hasilUpload['id'],
                        'url' => $hasilUpload['url']
                    ];
                } catch (\Exception $e) {
                    $this->addError('submissionFiles', 'Gagal Bypass ke Google Drive: ' . $e->getMessage());
                    return;
                }
            }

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

            try {
                $telegramToken = env('TELEGRAM_BOT_TOKEN');
                $telegramChatId = env('TELEGRAM_CHAT_ID');
                
                if ($telegramToken && $telegramChatId) {
                    $detailUrl = route('mission.detail', $task->id);
                    $catatan = $this->submissionNotes ? $this->submissionNotes : 'Tidak ada catatan.';
                    
                    $isiPesan = "🎉 *LAPORAN MISI SELESAI - CREW HQ!* 🎉\n\n"
                              . "Halo Tim! Ada tugas yang telah diselesaikan:\n\n"
                              . "📌 *Nama Tugas:* {$task->title}\n"
                              . "👤 *Diselesaikan Oleh:* {$task->assignee->name}\n"
                              . "💬 *Catatan Staf:* _{$catatan}_\n\n";

                    if (count($uploadedData) > 0) {
                        $isiPesan .= "🖼️ *Hasil Karya / Bukti Tayang:*\n";
                        foreach ($uploadedData as $index => $file) {
                            $isiPesan .= "▫️ [Lihat Hasil " . ($index + 1) . "](" . $file['url'] . ")\n";
                        }
                        $isiPesan .= "\n";
                    }

                    $isiPesan .= "👉 [Klik di Sini untuk Review Tugas]({$detailUrl})";

                    \Illuminate\Support\Facades\Http::withoutVerifying()
                        ->timeout(30)
                        ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id'      => $telegramChatId,
                            'text'         => $isiPesan,
                            'parse_mode'   => 'Markdown',
                            'disable_web_page_preview' => true,
                        ]);
                }
            } catch (\Exception $e) {}

            $this->closeSubmitModal();
            session()->flash('message', 'Kerja Bagus! Hasil karya & Laporan sudah terbang ke G-Drive & Telegram Bos! 🚀');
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
        if (!Auth::user()->hasRole('Super Admin') && !Auth::user()->can('Minta Revisi')) abort(403);
        
        $this->validate(['revisionNotes' => 'required|min:5']);
        $task = Task::findOrFail($this->selectedTaskId);

        if ($task->status === 'Submitted') {
            $task->update(['status' => 'In Progress', 'revision_notes' => $this->revisionNotes]);
            
            try {
                $telegramToken = env('TELEGRAM_BOT_TOKEN');
                $telegramChatId = env('TELEGRAM_CHAT_ID');
                
                if ($telegramToken && $telegramChatId) {
                    $detailUrl = route('mission.detail', $task->id);
                    $player = $task->assignee;
                    $isiPesan = "⚠️ *REVISI TUGAS DIBUTUHKAN!* ⚠️\n\n"
                              . "Halo {$player->name}, tugasmu dikembalikan untuk diperbaiki:\n\n"
                              . "📌 *Tugas:* {$task->title}\n"
                              . "💬 *Catatan Bos:* _{$this->revisionNotes}_\n\n"
                              . "Silakan cek Mission Board, perbaiki, dan submit ulang ya! 💪\n\n"
                              . "👉 [Klik di Sini untuk Lihat Detail Revisi]({$detailUrl})";

                    \Illuminate\Support\Facades\Http::withoutVerifying()
                        ->timeout(30)
                        ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id'      => $telegramChatId,
                            'text'         => $isiPesan,
                            'parse_mode'   => 'Markdown',
                            'disable_web_page_preview' => true,
                        ]);
                }
            } catch (\Exception $e) {}

            $this->closeRevisionModal();
            session()->flash('message', 'Misi dikembalikan ke staf untuk direvisi! 📝');
        }
    }

    public function approveMission($taskId)
    {
        if (!Auth::user()->hasRole('Super Admin') && !Auth::user()->can('Approve Misi')) abort(403);
        
        $task = Task::findOrFail($taskId);

        if ($task->status === 'Submitted') {
            $task->update(['status' => 'Completed']);
            $player = User::find($task->assignee_id);
            if ($player) {
                $player->coins += $task->reward_coins;
                $player->save();
            }

            try {
                $telegramToken = env('TELEGRAM_BOT_TOKEN');
                $telegramChatId = env('TELEGRAM_CHAT_ID');
                
                if ($telegramToken && $telegramChatId) {
                    $detailUrl = route('mission.detail', $task->id);
                    $isiPesan = "✅ *MISI DISETUJUI (APPROVED)!* ✅\n\n"
                              . "Kerja bagus! Misi berikut telah diverifikasi:\n\n"
                              . "📌 *Nama Tugas:* {$task->title}\n"
                              . "👤 *Dikerjakan Oleh:* {$player->name}\n"
                              . "💰 *Hadiah Cair:* +{$task->reward_coins} Koin\n\n"
                              . "Koin sudah otomatis masuk ke dompetmu! 🥳\n\n"
                              . "👉 [Klik di Sini untuk Lihat Tugas]({$detailUrl})";

                    Http::withoutVerifying()
                        ->timeout(30)
                        ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id'      => $telegramChatId,
                            'text'         => $isiPesan,
                            'parse_mode'   => 'Markdown',
                            'disable_web_page_preview' => true,
                        ]);
                }
            } catch (\Exception $e) {}

            session()->flash('message', 'Misi Disetujui! Koin hadiah dikirim. 💰✅');
        }
    }

    public function deleteMission($taskId)
    {
        if (!Auth::user()->hasRole('Super Admin')) abort(403);
        $task = Task::findOrFail($taskId);

        // --- MENGHAPUS PESAN TELEGRAM LAMA & MENGIRIM NOTIFIKASI DIHAPUS ---
        try {
            $telegramToken = env('TELEGRAM_BOT_TOKEN');
            $telegramChatId = env('TELEGRAM_CHAT_ID');
            $metrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            
            if ($telegramToken && $telegramChatId && isset($metrics['telegram_message_id'])) {
                \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->post("https://api.telegram.org/bot{$telegramToken}/deleteMessage", [
                        'chat_id'    => $telegramChatId,
                        'message_id' => $metrics['telegram_message_id']
                    ]);

                \Illuminate\Support\Facades\Http::withoutVerifying()
                    ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                        'chat_id'    => $telegramChatId,
                        'text'       => "🗑️ *MISI DIBATALKAN / DIHAPUS!*\n\nMisi berjudul *{$task->title}* telah ditarik kembali oleh Bos dan tidak lagi tersedia.",
                        'parse_mode' => 'Markdown'
                    ]);
            }
        } catch (\Exception $e) {}
        // -------------------------------------------------------------------

        // HAPUS FOLDER UTAMA MISI DARI GOOGLE DRIVE (SANGAT BERSIH & CEPAT)
        $metrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
        if (isset($metrics['gdrive_main_folder'])) {
            // Ini akan menghapus satu folder penuh beserta subfolder Mentahan & Hasil Karya di dalamnya!
            $this->hapusLangsungDariDrive($metrics['gdrive_main_folder'], true);
        } else {
            // (Sistem Lama / Legacy) Jika folder dinamis belum ada, hapus file satu per satu seperti biasa
            if (is_array($task->file_path)) {
                foreach ($task->file_path as $file) {
                    $path = is_array($file) ? ($file['path'] ?? null) : $file;
                    if ($path) { $this->hapusLangsungDariDrive($path); }
                }
            }

            if (is_array($task->submission_file_path)) {
                foreach ($task->submission_file_path as $file) {
                    $path = is_array($file) ? ($file['path'] ?? null) : $file;
                    if ($path) { $this->hapusLangsungDariDrive($path); }
                }
            }
        }

        $task->delete();
        session()->flash('message', 'Misi dihapus, dan Folder Misi SUDAH DIBERSIHKAN dari Google Drive! 🗑️');
    }

    public function render()
    {
        $query = Task::with('assignee');
        if ($this->filterStatus !== 'all') { $query->where('status', $this->filterStatus); }
        if ($this->sortDeadline === 'asc') { $query->orderBy('due_date', 'asc'); } 
        elseif ($this->sortDeadline === 'desc') { $query->orderBy('due_date', 'desc'); } 
        else { $query->latest(); }

        $tasks = $query->paginate(10);
        return view('livewire.mission-board', ['tasks' => $tasks]);
    }

    private function getGoogleAccessToken()
    {
        $response = Http::withoutVerifying()->post('https://oauth2.googleapis.com/token', [
            'client_id'     => env('GOOGLE_DRIVE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
            'refresh_token' => env('GOOGLE_DRIVE_REFRESH_TOKEN'),
            'grant_type'    => 'refresh_token',
        ])->json();

        return $response['access_token'] ?? null;
    }

    // FUNGSI BARU: Membuat folder di Google Drive
    private function buatFolderDrive($namaFolder, $parentFolderId)
    {
        $accessToken = $this->getGoogleAccessToken();
        if (!$accessToken) return null;

        $response = Http::withoutVerifying()
            ->withToken($accessToken)
            ->post('https://www.googleapis.com/drive/v3/files', [
                'name' => $namaFolder,
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => [$parentFolderId]
            ]);

        return $response->json('id');
    }

    // FUNGSI BARU: Mencari folder dulu, kalau tidak ada baru buat (Anti-Duplikat)
    private function cariAtauBuatFolder($namaFolder, $parentFolderId)
    {
        $accessToken = $this->getGoogleAccessToken();
        if (!$accessToken || !$parentFolderId) return env('GOOGLE_DRIVE_FOLDER_ID');

        // Cari folder berdasarkan nama dan letak parent-nya
        $query = "name='" . addslashes($namaFolder) . "' and '" . $parentFolderId . "' in parents and mimeType='application/vnd.google-apps.folder' and trashed=false";
        
        $response = Http::withoutVerifying()
            ->withToken($accessToken)
            ->get('https://www.googleapis.com/drive/v3/files', [
                'q' => $query,
                'fields' => 'files(id, name)'
            ]);

        $files = $response->json('files');

        // Jika foldernya ketemu, kembalikan ID-nya (Jangan buat baru)
        if (!empty($files)) {
            return $files[0]['id'];
        }

        // Jika tidak ketemu, barulah buat folder baru
        return $this->buatFolderDrive($namaFolder, $parentFolderId);
    }

    // DIMODIFIKASI: Menerima Parameter Target Folder ID
    private function uploadLangsungKeDrive($file, $namaFile, $targetFolderId = null)
    {
        $accessToken = $this->getGoogleAccessToken();
        if (!$accessToken) throw new \Exception('Gagal mendapatkan Access Token Google dari env.');

        // Gunakan folder target, atau fallback ke folder utama (root) di env
        $folderId = $targetFolderId ?? env('GOOGLE_DRIVE_FOLDER_ID');
        
        $metadata = json_encode(['name' => $namaFile, 'parents' => [$folderId]]);

        $response = Http::withoutVerifying()
            ->timeout(120)
            ->withToken($accessToken)
            ->attach('metadata', $metadata, 'metadata.json', ['Content-Type' => 'application/json'])
            ->attach('file', file_get_contents($file->getRealPath()), $namaFile, ['Content-Type' => $file->getMimeType()])
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,webViewLink')
            ->json();

        if (!isset($response['id'])) throw new \Exception('Upload Gagal: ' . json_encode($response));

        return [
            'id' => $response['id'],
            'url' => $response['webViewLink'] ?? '#'
        ];
    }

    // DIMODIFIKASI: Parameter tambahan untuk mendeteksi apakah yang dihapus File atau Folder
    private function hapusLangsungDariDrive($fileId, $isFolder = false)
    {
        if (!$fileId || (!$isFolder && (str_starts_with($fileId, '[') || str_starts_with($fileId, 'Mentahan') || str_starts_with($fileId, 'Hasil')))) return; 
        
        $accessToken = $this->getGoogleAccessToken();
        if ($accessToken) {
            Http::withoutVerifying()->withToken($accessToken)->delete("https://www.googleapis.com/drive/v3/files/{$fileId}");
        }
    }
}