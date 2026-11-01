<?php

namespace App\Support;

/**
 * Satu sumber untuk label & warna status misi di seluruh tampilan.
 * 'key' dipakai sebagai nilai data-status di CSS (avail, prog, review, done).
 */
class MissionStatus
{
    public const MAP = [
        'Available'   => ['key' => 'avail',  'label' => 'Tersedia'],
        'In Progress' => ['key' => 'prog',   'label' => 'Dikerjakan'],
        'Submitted'   => ['key' => 'review', 'label' => 'Review'],
        'Completed'   => ['key' => 'done',   'label' => 'Selesai'],
    ];

    public static function key(?string $status): string
    {
        return self::MAP[$status]['key'] ?? 'avail';
    }

    public static function label(?string $status): string
    {
        return self::MAP[$status]['label'] ?? ($status ?: 'Tersedia');
    }
}