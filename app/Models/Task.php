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
            'platform' => 'array', 
            'platform_metrics' => 'array',
            'file_path' => 'array', // <-- Tambahkan baris ini
            'submission_file_path' => 'array', // <-- Tambahkan baris ini
        ];
    }


     /**
     * Relasi: Mengambil Pemilik Tugas (Sekalipun orangnya sudah dihapus/dipecat)
     */
    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id')->withTrashed();
    }
}