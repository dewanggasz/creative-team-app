<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialMediaStat extends Model
{
    use HasFactory;

    protected $fillable = [
        'record_date',
        'instagram_followers',
        'tiktok_followers',
        'ig_engagement_rate',
        'tiktok_engagement_rate',
    ];
}