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
        'caption',
        'hashtags',
        'platform',
        'due_date',
        'reward_coins',
        'status',
        'file_path',
        'submission_url',
        'submission_file_path',
        'submission_notes',
        'revision_notes',
        'assignee_id',
        'creator_id', // <-- Tambahan kolom baru untuk mencatat pembuat misi
        'views',
        'likes',
        'comments',
        'platform_metrics',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'platform' => 'array', 
            'platform_metrics' => 'array',
            'file_path' => 'array',
            'submission_file_path' => 'array',
        ];
    }

    /**
     * Relasi: Mengambil Pemilik Tugas (Pengambil Misi)
     */
    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id')->withTrashed();
    }

    /**
     * Relasi: Mengambil Pembuat Misi (Misal: User A, Manager, Bos)
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id')->withTrashed();
    }
}