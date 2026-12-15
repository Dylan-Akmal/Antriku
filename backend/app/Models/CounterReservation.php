<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CounterReservation extends Model
{
    public const STATUS_BOOKED = 'booked';
    public const STATUS_CHECKED_IN = 'checked_in';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_NO_SHOW = 'no_show';

    public const BLOCKING_STATUSES = [
        self::STATUS_BOOKED,
        self::STATUS_CHECKED_IN,
    ];

    protected $fillable = [
        'counter_id',
        'created_by',
        'reserved_date',
        'start_time',
        'end_time',
        'customer_name',
        'customer_phone',
        'notes',
        'status',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'reserved_date' => 'date',
            'checked_in_at' => 'datetime',
        ];
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Reservasi yang sedang mengunci unit pada waktu tertentu.
     * Jam mulai ikut, jam selesai tidak ikut.
     */
    public function scopeActiveAt(Builder $query, CarbonInterface $moment): Builder
    {
        $time = $moment->format('H:i:s');

        return $query->whereIn('status', self::BLOCKING_STATUSES)
            ->whereDate('reserved_date', $moment->toDateString())
            ->where('start_time', '<=', $time)
            ->where('end_time', '>', $time);
    }
}