<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CoinLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'balance_after',
        'source_type',
        'description',
    ];

    /**
     * Relasi: Log Koin ini milik siapa?
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}