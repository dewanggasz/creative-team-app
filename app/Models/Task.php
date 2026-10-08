<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;

    /**
     * Atribut yang diizinkan untuk diisi secara massal (Mass Assignment)
     */
    protected $fillable = [
        'title',
        'description',
        'platform',
        'status',
        'due_date',
        'assignee_id',
        'file_path',
        'submission_url',
        'reward_coins',
        'revision_notes', // <-- Tambahkan ini
        'submission_notes',
    ];

    /**
     * Casting tipe data agar Laravel otomatis mengubah formatnya.
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'platform' => 'array', // <-- Tambahkan ini agar array otomatis diubah jadi teks di database
        ];
    }

    /**
     * Relasi ke model User
     * Setiap 1 Task (Tugas) dimiliki/dikerjakan oleh 1 User (Assignee)
     */
    public function assignee(): BelongsTo
    {
        // Parameter kedua ('assignee_id') adalah nama kolom foreign key kita di database
        return $this->belongsTo(User::class, 'assignee_id');
    }
}