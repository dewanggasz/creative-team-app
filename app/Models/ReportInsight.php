<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportInsight extends Model
{
    use HasFactory;

    protected $fillable = [
        'start_date',
        'end_date',
        'issue',
        'solution',
        'ai_provider',   // AI yang menulis (Gemini, Groq, dst.)
        'ai_model',
        'generated_at',  // kapan AI terakhir membuatnya
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }
}