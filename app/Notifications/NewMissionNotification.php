<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramChannel;
use NotificationChannels\Telegram\TelegramMessage;
use App\Models\Task;

class NewMissionNotification extends Notification
{
    use Queueable;

    public $task;

    /**
     * Menerima data misi (Task) saat notifikasi dipanggil.
     */
    public function __construct(Task $task)
    {
        $this->task = $task;
    }

    /**
     * Menentukan bahwa notifikasi ini akan dikirim lewat Telegram.
     */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    /**
     * Menyusun pesan yang akan dikirim ke Telegram.
     */
    public function toTelegram($notifiable)
    {
        // URL menuju website kita (diubah sesuai domain jika sudah online)
        $url = url('/missions');

        return TelegramMessage::create()
            // Mengambil ID tujuan dari .env
            ->to(env('TELEGRAM_CHAT_ID'))
            // Isi pesan menggunakan Markdown (tebal, miring, dll)
            ->content("🚨 *NEW MISSION UNLOCKED!* 🚨\n\n" .
                      "Bos baru saja menjatuhkan misi baru untuk diselesaikan:\n\n" .
                      "🎯 *Judul Misi:* {$this->task->title}\n" .
                      "📱 *Platform:* {$this->task->platform}\n" .
                      "⏳ *Deadline:* {$this->task->due_date->format('d M Y')}\n\n" .
                      "Segera login ke HUB HQ dan kerjakan untuk mendapatkan koin/exp! 🔥")
            // Tombol interaktif di bawah chat Telegram
            ->button('🎮 Buka Mission Board', $url);
    }
}