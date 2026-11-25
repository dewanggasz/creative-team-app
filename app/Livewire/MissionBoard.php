<?php

namespace App\Livewire;

use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class MissionBoard extends Component
{
    use WithFileUploads, WithPagination;

    private const PLATFORMS = [
        'Instagram', 'TikTok', 'YouTube', 'Facebook', 'X / Twitter',
        'LinkedIn', 'Website', 'Email', 'Internal Design', 'Print Out',
    ];

    private const MAX_UPLOAD_FILES = 10;

    private const MAX_UPLOAD_BYTES = 209715200;

    private ?string $googleAccessToken = null;

    private bool $googleTokenAttempted = false;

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

    public function updatingFilterStatus()
    {
        $this->resetPage();
    }

    public function updatingSortDeadline()
    {
        $this->resetPage();
    }

    public function updatingViewType()
    {
        $this->resetPage();
    }

    // --- FUNGSI BARU: Hapus File Mentahan Sebelum Upload ---
    public function removeRawFile($index)
    {
        if (isset($this->rawFiles[$index])) {
            unset($this->rawFiles[$index]);
            $this->rawFiles = array_values($this->rawFiles); // Merapikan urutan index array
        }
    }

    // --- FUNGSI BARU: Hapus File Hasil Karya Sebelum Upload ---
    public function removeSubmissionFile($index)
    {
        if (isset($this->submissionFiles[$index])) {
            unset($this->submissionFiles[$index]);
            $this->submissionFiles = array_values($this->submissionFiles); // Merapikan urutan index array
        }
    }

    public function createMission()
    {
        if (! Auth::user()->hasRole('Super Admin') && ! Auth::user()->can('Buat Misi')) {
            abort(403, 'Akses Ditolak: Kamu tidak memiliki izin untuk membuat misi.');
        }

        $this->validate([
            'title' => 'required|string|min:3|max:255',
            'platform' => 'required|array|min:1',
            'platform.*' => ['required', 'string', 'distinct', Rule::in(self::PLATFORMS)],
            'due_date' => 'required|date',
            'reward_coins' => 'required|integer|min:10|max:100000',
            'rawFiles' => ['array', 'max:'.self::MAX_UPLOAD_FILES],
            'rawFiles.*' => 'nullable|file|max:20480',
        ]);

        if (! $this->isUploadSizeWithinLimit($this->rawFiles)) {
            $this->addError('rawFiles', 'Total ukuran file bahan mentahan maksimal 200 MB.');

            return;
        }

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
        $mainFolderId = null;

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
        $driveWarning = false;
        try {
            $rootFolderId = config('filesystems.disks.google.folder');
            if (! $rootFolderId) {
                throw new \RuntimeException('Google Drive root folder is not configured.');
            }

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
                $rawFolderId = $this->buatFolderDrive('Bahan Mentahan', $mainFolderId);
                $resultFolderId = $this->buatFolderDrive('Hasil Karya', $mainFolderId);

                $metrics['gdrive_raw_folder'] = $rawFolderId;
                $metrics['gdrive_result_folder'] = $resultFolderId;
            }
        } catch (\Throwable $e) {
            Log::warning('Mission folder setup failed.', [
                'task_id' => $newTask->id,
                'exception' => $e,
            ]);
            $driveWarning = true;
        }

        // 3. Upload File Mentahan (Jika ada) langsung ke sub-folder "Bahan Mentahan"
        $uploadedData = [];
        if (! empty($this->rawFiles)) {
            foreach ($this->rawFiles as $file) {
                try {
                    $namaFileAsli = $file->getClientOriginalName();
                    $namaBaru = "[Mentahan] {$this->title} - {$namaFileAsli}";

                    // Gunakan sub-folder khusus, jika gagal buat folder gunakan root folder
                    $targetFolder = $rawFolderId ?? config('filesystems.disks.google.folder');
                    $hasilUpload = $this->uploadLangsungKeDrive($file, $namaBaru, $targetFolder);

                    $uploadedData[] = [
                        'path' => $hasilUpload['id'],
                        'url' => $hasilUpload['url'],
                    ];
                } catch (\Exception $e) {
                    Log::warning('Mission source file upload failed.', [
                        'task_id' => $newTask->id,
                        'exception' => $e,
                    ]);
                    $this->addError('rawFiles', 'Gagal mengunggah file ke Google Drive. Periksa koneksi/integrasi, lalu coba lagi.');
                    $this->cleanupDriveUploads($uploadedData);
                    if ($mainFolderId) {
                        try {
                            $this->hapusLangsungDariDrive($mainFolderId, true);
                        } catch (\Throwable $cleanupException) {
                            Log::warning('Mission folder cleanup failed after source upload failure.', [
                                'task_id' => $newTask->id,
                                'exception_type' => $cleanupException::class,
                            ]);
                        }
                    }
                    $newTask->delete();

                    return;
                }
            }
        }

        // 4. Update task dengan file dan folder ID yang baru terbentuk
        $newTask->update([
            'file_path' => $uploadedData,
            'platform_metrics' => $metrics,
            'gdrive_main_folder_id' => $mainFolderId,
        ]);

        // MENGIRIM NOTIFIKASI TELEGRAM DENGAN LINK DINAMIS (ROUTE) & MENYIMPAN MESSAGE ID
        try {
            $telegramToken = config('services.telegram.bot_token');
            $telegramChatId = config('services.telegram.chat_id');

            if ($telegramToken && $telegramChatId) {
                $detailUrl = route('mission.detail', $newTask->id);

                $isiPesan = "🚨 *NEW MISSION UNLOCKED!* 🚨\n\n"
                          ."Bos baru saja menjatuhkan misi baru:\n\n"
                          ."📌 *Judul:* {$this->title}\n"
                          .'📅 *Deadline:* '.Carbon::parse($this->due_date)->format('d M Y')."\n"
                          ."🪙 *Reward:* {$this->reward_coins} Koin\n\n";

                if (count($uploadedData) > 0) {
                    $isiPesan .= "📁 *Bahan Mentahan:*\n";
                    foreach ($uploadedData as $index => $file) {
                        $isiPesan .= '▫️ [Buka File '.($index + 1).']('.$file['url'].")\n";
                    }
                    $isiPesan .= "\n";
                }

                $isiPesan .= "Ayo segera buka web Crew HQ dan ambil misinya! 🏃‍♂️💨\n\n";
                $isiPesan .= "👉 [Klik di Sini untuk Lihat & Ambil Misi]({$detailUrl})";

                $response = Http::connectTimeout(5)
                    ->timeout(30)
                    ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                        'chat_id' => $telegramChatId,
                        'text' => $isiPesan,
                        'parse_mode' => 'Markdown',
                        'disable_web_page_preview' => true,
                    ])
                    ->throw();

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
        } catch (\Throwable $e) {
            Log::warning('New mission Telegram notification failed.', [
                'task_id' => $newTask->id,
                'exception_type' => $e::class,
            ]);
            $driveWarning = true;
        }

        $this->reset(['title', 'platform', 'due_date', 'reward_coins', 'rawFiles']);
        $this->resetPage();
        session()->flash('message', 'Misi Baru & File Mentahan Sukses Mendarat di G-Drive! 🚀');
        if ($driveWarning) {
            session()->flash('error', 'Misi tersimpan, tetapi sebagian integrasi Google Drive/Telegram gagal. Periksa log aplikasi.');
        }
    }

    public function takeMission($taskId)
    {
        $executiveRoles = ['Super Admin', 'CEO', 'Manager', 'HR', 'GA', 'Supervisor', 'Trainer', 'Finance', 'IT'];

        if (Auth::user()->hasAnyRole($executiveRoles) && ! Auth::user()->can('Ambil Misi')) {
            session()->flash('error', 'Jabatan kamu tidak ditugaskan untuk mengerjakan misi! 🛑');

            return;
        }

        $claimed = Task::whereKey($taskId)
            ->where('status', 'Available')
            ->update([
                'assignee_id' => Auth::id(),
                'status' => 'In Progress',
                'revision_notes' => null,
            ]);

        if ($claimed === 1) {
            session()->flash('message', 'Misi Berhasil Diambil! Selamat Mengerjakan! 🎮');
        }
    }

    public function openSubmitModal($taskId)
    {
        $task = Task::findOrFail($taskId);
        abort_unless(
            (int) $task->assignee_id === (int) Auth::id() && $task->status === 'In Progress',
            403
        );

        $this->selectedTaskId = $task->id;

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
        $task = Task::findOrFail($this->selectedTaskId);
        abort_unless(
            (int) $task->assignee_id === (int) Auth::id() && $task->status === 'In Progress',
            403
        );

        $this->validate([
            'submissionFiles' => ['required', 'array', 'min:1', 'max:'.self::MAX_UPLOAD_FILES],
            'submissionFiles.*' => 'file|max:51200',
            'submissionNotes' => 'nullable|string',
            'email_sent' => 'nullable|integer|min:0|max:2147483647',
        ], [
            'submissionFiles.required' => 'Wajib upload minimal 1 file hasil karyamu!',
        ]);

        if (! $this->isUploadSizeWithinLimit($this->submissionFiles)) {
            $this->addError('submissionFiles', 'Total ukuran file hasil karya maksimal 200 MB.');

            return;
        }

        if ((int) $task->assignee_id === (int) Auth::id() && $task->status === 'In Progress') {

            $newUploads = [];

            // Ambil ID sub-folder 'Hasil Karya', jika tidak ada kembali ke folder utama root
            $metrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
            $targetFolder = $metrics['gdrive_result_folder'] ?? config('filesystems.disks.google.folder');

            foreach ($this->submissionFiles as $file) {
                try {
                    $namaFileAsli = $file->getClientOriginalName();
                    $namaBaru = "[Hasil] {$task->title} (oleh {$task->assignee->name}) - {$namaFileAsli}";

                    // Mendaratkan file tepat ke sub-folder "Hasil Karya"
                    $hasilUpload = $this->uploadLangsungKeDrive($file, $namaBaru, $targetFolder);

                    $newUploads[] = [
                        'path' => $hasilUpload['id'],
                        'url' => $hasilUpload['url'],
                    ];
                } catch (\Exception $e) {
                    Log::warning('Mission submission upload failed.', [
                        'task_id' => $task->id,
                        'exception' => $e,
                    ]);
                    $this->cleanupDriveUploads($newUploads);
                    $this->addError('submissionFiles', 'Gagal mengunggah file ke Google Drive. Periksa koneksi/integrasi, lalu coba lagi.');

                    return;
                }
            }

            try {
                $taskUpdated = DB::transaction(function () use ($task, $newUploads): bool {
                    $lockedTask = Task::query()->lockForUpdate()->findOrFail($task->id);

                    if (
                        (int) $lockedTask->assignee_id !== (int) Auth::id()
                        || $lockedTask->status !== 'In Progress'
                    ) {
                        return false;
                    }

                    $uploadedData = is_array($lockedTask->submission_file_path)
                        ? $lockedTask->submission_file_path
                        : [];
                    $metrics = is_array($lockedTask->platform_metrics)
                        ? $lockedTask->platform_metrics
                        : [];
                    $platforms = is_array($lockedTask->platform)
                        ? $lockedTask->platform
                        : (json_decode($lockedTask->platform, true) ?? []);

                    if (in_array('Email', $platforms, true)) {
                        $metrics['Email'] = ['sent' => (int) $this->email_sent];
                    }

                    $lockedTask->update([
                        'submission_url' => null,
                        'submission_file_path' => array_merge($uploadedData, $newUploads),
                        'submission_notes' => $this->submissionNotes,
                        'platform_metrics' => $metrics,
                        'status' => 'Submitted',
                    ]);

                    return true;
                });
            } catch (\Throwable $e) {
                $this->cleanupDriveUploads($newUploads);
                Log::error('Mission submission persistence failed after file upload.', [
                    'task_id' => $task->id,
                    'exception_type' => $e::class,
                ]);
                $this->addError('submissionFiles', 'Pengiriman gagal disimpan. File baru dibersihkan jika memungkinkan; silakan coba lagi.');

                return;
            }

            if (! $taskUpdated) {
                $this->cleanupDriveUploads($newUploads);
                $this->addError('submissionFiles', 'Misi ini sudah tidak dapat dikirim. Muat ulang halaman dan periksa statusnya.');

                return;
            }

            $uploadedData = array_merge(
                is_array($task->submission_file_path) ? $task->submission_file_path : [],
                $newUploads
            );
            $task->refresh();

            try {
                $telegramToken = config('services.telegram.bot_token');
                $telegramChatId = config('services.telegram.chat_id');

                if ($telegramToken && $telegramChatId) {
                    $detailUrl = route('mission.detail', $task->id);
                    $catatan = $this->submissionNotes ? $this->submissionNotes : 'Tidak ada catatan.';

                    $isiPesan = "🎉 *LAPORAN MISI SELESAI - CREW HQ!* 🎉\n\n"
                              ."Halo Tim! Ada tugas yang telah diselesaikan:\n\n"
                              ."📌 *Nama Tugas:* {$task->title}\n"
                              ."👤 *Diselesaikan Oleh:* {$task->assignee->name}\n"
                              ."💬 *Catatan Staf:* _{$catatan}_\n\n";

                    if (count($uploadedData) > 0) {
                        $isiPesan .= "🖼️ *Hasil Karya / Bukti Tayang:*\n";
                        foreach ($uploadedData as $index => $file) {
                            $isiPesan .= '▫️ [Lihat Hasil '.($index + 1).']('.$file['url'].")\n";
                        }
                        $isiPesan .= "\n";
                    }

                    $isiPesan .= "👉 [Klik di Sini untuk Review Tugas]({$detailUrl})";

                    Http::connectTimeout(5)
                        ->timeout(30)
                        ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id' => $telegramChatId,
                            'text' => $isiPesan,
                            'parse_mode' => 'Markdown',
                            'disable_web_page_preview' => true,
                        ])
                        ->throw();
                }
            } catch (\Throwable $e) {
                Log::warning('Mission submission Telegram notification failed.', [
                    'task_id' => $task->id,
                    'exception_type' => $e::class,
                ]);
                session()->flash('error', 'Submission tersimpan, tetapi notifikasi Telegram gagal dikirim. Periksa log aplikasi.');
            }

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
        if (! Auth::user()->hasRole('Super Admin') && ! Auth::user()->can('Minta Revisi')) {
            abort(403);
        }

        $this->validate(['revisionNotes' => 'required|min:5']);
        $updated = Task::whereKey($this->selectedTaskId)
            ->where('status', 'Submitted')
            ->update([
                'status' => 'In Progress',
                'revision_notes' => $this->revisionNotes,
            ]);

        if ($updated === 1) {
            $task = Task::with('assignee')->findOrFail($this->selectedTaskId);

            try {
                $telegramToken = config('services.telegram.bot_token');
                $telegramChatId = config('services.telegram.chat_id');

                if ($telegramToken && $telegramChatId && $task->assignee) {
                    $detailUrl = route('mission.detail', $task->id);
                    $player = $task->assignee;
                    $isiPesan = "⚠️ *REVISI TUGAS DIBUTUHKAN!* ⚠️\n\n"
                              ."Halo {$player->name}, tugasmu dikembalikan untuk diperbaiki:\n\n"
                              ."📌 *Tugas:* {$task->title}\n"
                              ."💬 *Catatan Bos:* _{$this->revisionNotes}_\n\n"
                              ."Silakan cek Mission Board, perbaiki, dan submit ulang ya! 💪\n\n"
                              ."👉 [Klik di Sini untuk Lihat Detail Revisi]({$detailUrl})";

                    Http::connectTimeout(5)
                        ->timeout(30)
                        ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id' => $telegramChatId,
                            'text' => $isiPesan,
                            'parse_mode' => 'Markdown',
                            'disable_web_page_preview' => true,
                        ])
                        ->throw();
                }
            } catch (\Throwable $e) {
                Log::warning('Mission revision Telegram notification failed.', [
                    'task_id' => $task->id,
                    'exception_type' => $e::class,
                ]);
                session()->flash('error', 'Revisi tersimpan, tetapi notifikasi Telegram gagal dikirim. Periksa log aplikasi.');
            }

            $this->closeRevisionModal();
            session()->flash('message', 'Misi dikembalikan ke staf untuk direvisi! 📝');
        }
    }

    public function approveMission($taskId)
    {
        if (! Auth::user()->hasRole('Super Admin') && ! Auth::user()->can('Approve Misi')) {
            abort(403);
        }

        $approvedTask = DB::transaction(function () use ($taskId): ?Task {
            $task = Task::query()->lockForUpdate()->findOrFail($taskId);

            if ($task->status !== 'Submitted') {
                return null;
            }

            $task->update(['status' => 'Completed']);
            if ($task->assignee_id) {
                User::whereKey($task->assignee_id)->increment('coins', (int) $task->reward_coins);
            }

            return $task;
        });

        if ($approvedTask) {
            $task = $approvedTask->load('assignee');
            $player = $task->assignee;

            try {
                $telegramToken = config('services.telegram.bot_token');
                $telegramChatId = config('services.telegram.chat_id');

                if ($telegramToken && $telegramChatId && $player) {
                    $detailUrl = route('mission.detail', $task->id);
                    $isiPesan = "✅ *MISI DISETUJUI (APPROVED)!* ✅\n\n"
                              ."Kerja bagus! Misi berikut telah diverifikasi:\n\n"
                              ."📌 *Nama Tugas:* {$task->title}\n"
                              ."👤 *Dikerjakan Oleh:* {$player->name}\n"
                              ."💰 *Hadiah Cair:* +{$task->reward_coins} Koin\n\n"
                              ."Koin sudah otomatis masuk ke dompetmu! 🥳\n\n"
                              ."👉 [Klik di Sini untuk Lihat Tugas]({$detailUrl})";

                    Http::connectTimeout(5)
                        ->timeout(30)
                        ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                            'chat_id' => $telegramChatId,
                            'text' => $isiPesan,
                            'parse_mode' => 'Markdown',
                            'disable_web_page_preview' => true,
                        ])
                        ->throw();
                }
            } catch (\Throwable $e) {
                Log::warning('Mission approval Telegram notification failed.', [
                    'task_id' => $task->id,
                    'exception_type' => $e::class,
                ]);
                session()->flash('error', 'Misi disetujui dan reward diberikan, tetapi notifikasi Telegram gagal. Periksa log aplikasi.');
            }

            session()->flash('message', 'Misi Disetujui! Koin hadiah dikirim. 💰✅');
        }
    }

    public function deleteMission($taskId)
    {
        if (! Auth::user()->hasRole('Super Admin')) {
            abort(403);
        }
        $task = Task::findOrFail($taskId);
        $metrics = is_array($task->platform_metrics) ? $task->platform_metrics : [];
        $legacyFolderUnverified = ! $task->gdrive_main_folder_id && isset($metrics['gdrive_main_folder']);

        try {
            if ($task->gdrive_main_folder_id) {
                $this->hapusLangsungDariDrive((string) $task->gdrive_main_folder_id, true);
            } else {
                foreach ([$task->file_path, $task->submission_file_path] as $files) {
                    if (! is_array($files)) {
                        continue;
                    }

                    foreach ($files as $file) {
                        $path = is_array($file) ? ($file['path'] ?? null) : $file;
                        if ($path) {
                            $this->hapusLangsungDariDrive((string) $path);
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('Mission Drive cleanup failed; mission was not deleted.', [
                'task_id' => $task->id,
                'exception' => $e,
            ]);
            session()->flash('error', 'File Drive tidak dapat diverifikasi/dihapus. Misi tetap disimpan; periksa log aplikasi.');

            return;
        }

        try {
            $telegramToken = config('services.telegram.bot_token');
            $telegramChatId = config('services.telegram.chat_id');

            if ($telegramToken && $telegramChatId && isset($metrics['telegram_message_id'])) {
                Http::connectTimeout(5)
                    ->timeout(15)
                    ->post("https://api.telegram.org/bot{$telegramToken}/deleteMessage", [
                        'chat_id' => $telegramChatId,
                        'message_id' => $metrics['telegram_message_id'],
                    ])->throw();

                Http::connectTimeout(5)
                    ->timeout(15)
                    ->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                        'chat_id' => $telegramChatId,
                        'text' => "🗑️ *MISI DIBATALKAN / DIHAPUS!*\n\nMisi berjudul *{$task->title}* telah ditarik kembali oleh Bos dan tidak lagi tersedia.",
                        'parse_mode' => 'Markdown',
                    ])->throw();
            }
        } catch (\Throwable $e) {
            Log::warning('Mission deletion Telegram notification failed.', [
                'task_id' => $task->id,
                'exception_type' => $e::class,
            ]);
            session()->flash('error', 'Misi terhapus, tetapi notifikasi Telegram gagal dikirim. Periksa log aplikasi.');
        }

        $task->delete();
        session()->flash('message', 'Misi dihapus dan file Drive yang terdaftar telah dibersihkan.');
        if ($legacyFolderUnverified) {
            session()->flash('error', 'Folder Drive legacy tidak dihapus karena ID-nya tidak dapat diverifikasi dengan aman.');
        }
    }

    public function render()
    {
        $query = Task::with('assignee');
        if ($this->filterStatus !== 'all') {
            $query->where('status', $this->filterStatus);
        }
        if ($this->sortDeadline === 'asc') {
            $query->orderBy('due_date', 'asc');
        } elseif ($this->sortDeadline === 'desc') {
            $query->orderBy('due_date', 'desc');
        } else {
            $query->latest();
        }

        $tasks = $query->paginate(10);

        return view('livewire.mission-board', ['tasks' => $tasks]);
    }

    private function getGoogleAccessToken(): string
    {
        if (! $this->googleTokenAttempted) {
            $this->googleTokenAttempted = true;
            $response = Http::asForm()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => config('filesystems.disks.google.clientId'),
                    'client_secret' => config('filesystems.disks.google.clientSecret'),
                    'refresh_token' => config('filesystems.disks.google.refreshToken'),
                    'grant_type' => 'refresh_token',
                ])
                ->throw()
                ->json();

            $this->googleAccessToken = $response['access_token'] ?? null;
        }

        if (! $this->googleAccessToken) {
            throw new \RuntimeException('Google Drive access token is unavailable.');
        }

        return $this->googleAccessToken;
    }

    private function buatFolderDrive(string $namaFolder, ?string $parentFolderId): string
    {
        if (! $parentFolderId) {
            throw new \RuntimeException('Google Drive parent folder is unavailable.');
        }

        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->withToken($this->getGoogleAccessToken())
            ->post('https://www.googleapis.com/drive/v3/files', [
                'name' => $namaFolder,
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents' => [$parentFolderId],
            ])
            ->throw();

        $folderId = $response->json('id');
        if (! is_string($folderId) || $folderId === '') {
            throw new \RuntimeException('Google Drive did not return a folder ID.');
        }

        return $folderId;
    }

    private function cariAtauBuatFolder(string $namaFolder, ?string $parentFolderId): string
    {
        if (! $parentFolderId) {
            throw new \RuntimeException('Google Drive parent folder is unavailable.');
        }

        $escapedName = str_replace(['\\', "'"], ['\\\\', "\\'"], $namaFolder);
        $query = "name='{$escapedName}' and '{$parentFolderId}' in parents and mimeType='application/vnd.google-apps.folder' and trashed=false";
        $response = Http::connectTimeout(5)
            ->timeout(15)
            ->withToken($this->getGoogleAccessToken())
            ->get('https://www.googleapis.com/drive/v3/files', [
                'q' => $query,
                'fields' => 'files(id, name)',
                'pageSize' => 100,
            ])
            ->throw();

        $folderId = $response->json('files.0.id');
        if (is_string($folderId) && $folderId !== '') {
            return $folderId;
        }

        return $this->buatFolderDrive($namaFolder, $parentFolderId);
    }

    private function uploadLangsungKeDrive($file, string $namaFile, ?string $targetFolderId = null): array
    {
        $folderId = $targetFolderId ?? config('filesystems.disks.google.folder');
        if (! $folderId) {
            throw new \RuntimeException('Google Drive destination folder is not configured.');
        }

        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Uploaded file could not be opened for streaming.');
        }

        try {
            $metadata = json_encode(
                ['name' => $namaFile, 'parents' => [$folderId]],
                JSON_THROW_ON_ERROR
            );
            $response = Http::connectTimeout(5)
                ->timeout(120)
                ->withToken($this->getGoogleAccessToken())
                ->attach('metadata', $metadata, 'metadata.json', ['Content-Type' => 'application/json'])
                ->attach('file', $stream, $namaFile, ['Content-Type' => $file->getMimeType()])
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&fields=id,webViewLink')
                ->throw()
                ->json();

            if (! isset($response['id'])) {
                throw new \RuntimeException('Google Drive upload response did not contain a file ID.');
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return [
            'id' => $response['id'],
            'url' => $response['webViewLink'] ?? '#',
        ];
    }

    private function hapusLangsungDariDrive(string $fileId, bool $isFolder = false): void
    {
        if (
            ! $isFolder
            && (
                str_starts_with($fileId, '[')
                || str_starts_with($fileId, 'Mentahan')
                || str_starts_with($fileId, 'Hasil')
            )
        ) {
            return;
        }

        $accessToken = $this->getGoogleAccessToken();
        if (! $this->driveItemBelongsToConfiguredRoot($fileId, $accessToken, $isFolder)) {
            throw new \RuntimeException('Google Drive item is outside the configured mission folder.');
        }

        Http::connectTimeout(5)
            ->timeout(15)
            ->withToken($accessToken)
            ->delete('https://www.googleapis.com/drive/v3/files/'.rawurlencode($fileId))
            ->throw();
    }

    private function driveItemBelongsToConfiguredRoot(string $fileId, string $accessToken, bool $isFolder): bool
    {
        $rootFolderId = config('filesystems.disks.google.folder');
        if (! $rootFolderId || $fileId === '') {
            return false;
        }

        $currentId = $fileId;
        for ($depth = 0; $depth < 8; $depth++) {
            if ($currentId === $rootFolderId) {
                return $fileId !== $rootFolderId;
            }

            $response = Http::connectTimeout(5)
                ->timeout(15)
                ->withToken($accessToken)
                ->get('https://www.googleapis.com/drive/v3/files/'.rawurlencode($currentId), [
                    'fields' => 'id,mimeType,parents,trashed',
                ])
                ->throw();
            $item = $response->json();

            if ($depth === 0) {
                $isDriveFolder = ($item['mimeType'] ?? null) === 'application/vnd.google-apps.folder';
                if ($isDriveFolder !== $isFolder || ($item['trashed'] ?? false)) {
                    return false;
                }
            }

            $parentId = $item['parents'][0] ?? null;
            if (! is_string($parentId) || $parentId === '') {
                return false;
            }

            $currentId = $parentId;
        }

        return false;
    }

    private function isUploadSizeWithinLimit(array $files): bool
    {
        $totalBytes = 0;
        foreach ($files as $file) {
            if ($file) {
                $totalBytes += $file->getSize();
            }
        }

        return $totalBytes <= self::MAX_UPLOAD_BYTES;
    }

    private function cleanupDriveUploads(array $uploads): void
    {
        foreach ($uploads as $upload) {
            try {
                $this->hapusLangsungDariDrive((string) $upload['path']);
            } catch (\Throwable $e) {
                Log::warning('Partial mission upload cleanup failed.', [
                    'file_id' => $upload['path'] ?? null,
                    'exception' => $e,
                ]);
            }
        }
    }
}