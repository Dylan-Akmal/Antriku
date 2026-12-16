<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LocationHour extends Model
{
    public const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public $timestamps = false;

    protected $fillable = [
        'location_id',
        'day_of_week',
        'open_time',
        'close_time',
        'is_closed',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_closed' => 'boolean',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Jam buka bawaan: Senin-Sabtu 08:00-17:00, Minggu tutup.
     */
    public static function defaults(): array
    {
        return collect(range(1, 7))->map(fn (int $day) => [
            'day_of_week' => $day,
            'open_time' => $day === 7 ? null : '08:00',
            'close_time' => $day === 7 ? null : '17:00',
            'is_closed' => $day === 7,
        ])->all();
    }
}