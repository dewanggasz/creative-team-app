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
        'platform',
        'due_date',
        'reward_coins',
        'status',
        'file_path',
        'submission_url',
        'submission_notes',
        'revision_notes',
        'assignee_id',
        'views', 
        'likes', 
        'comments',
        'platform_metrics',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'platform' => 'array', // Mengubah string JSON platform menjadi Array otomatis
            'platform_metrics' => 'array', // <-- Tambahkan baris ini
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