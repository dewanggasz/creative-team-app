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

        $uploadedData = [];

        if (!empty($this->rawFiles)) {
            foreach ($this->rawFiles as $file) {
                try {
                    $namaFileAsli = $file->getClientOriginalName();
                    $namaBaru = "[Mentahan] {$this->title} - {$namaFileAsli}";
                    
                    $hasilUpload = $this->uploadLangsungKeDrive($file, $namaBaru);
                    
                    $uploadedData[] = [
                        'path' => $hasilUpload['id'], 
                        'url' => $hasilUpload['url']
                    ]; 
                } catch (\Exception $e) {
                    $this->addError('rawFiles', 'Gagal Bypass ke Google Drive: ' . $e->getMessage());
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
            'creator_id' => Auth::id(), 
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

            foreach ($this->submissionFiles as $file) {
                try {
                    $namaFileAsli = $file->getClientOriginalName();
                    $namaBaru = "[Hasil] {$task->title} (oleh {$task->assignee->name}) - {$namaFileAsli}";
                    
                    $hasilUpload = $this->uploadLangsungKeDrive($file, $namaBaru);
                    
                    $uploadedData[] = [
                        'path' => $hasilUpload['id'],
                        'url' => $hasilUpload['url']
                    ];
                } catch (\Exception $e) {
                    $this->addError('submissionFiles', 'Gagal Bypass ke Google Drive: ' . $e->getMessage());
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

        $task->delete();
        session()->flash('message', 'Misi dihapus, dan semua filenya SUDAH DIBERSIHKAN dari Google Drive! 🗑️');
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

    private function uploadLangsungKeDrive($file, $namaFile)
    {
        $accessToken = $this->getGoogleAccessToken();
        if (!$accessToken) throw new \Exception('Gagal mendapatkan Access Token Google dari env.');

        $folderId = env('GOOGLE_DRIVE_FOLDER_ID');
        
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

    private function hapusLangsungDariDrive($fileId)
    {
        if (!$fileId || str_starts_with($fileId, '[') || str_starts_with($fileId, 'Mentahan') || str_starts_with($fileId, 'Hasil')) return; 
        
        $accessToken = $this->getGoogleAccessToken();
        if ($accessToken) {
            Http::withoutVerifying()->withToken($accessToken)->delete("https://www.googleapis.com/drive/v3/files/{$fileId}");
        }
    }
}