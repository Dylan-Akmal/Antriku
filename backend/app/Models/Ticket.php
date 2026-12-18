<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{

    use HasFactory;
    
    public const STATUS_WAITING = 'waiting';
    public const STATUS_CALLED = 'called';
    public const STATUS_SERVING = 'serving';
    public const STATUS_DONE = 'done';
    public const STATUS_NO_SHOW = 'no_show';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    public const ACTIVE_STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_CALLED,
        self::STATUS_SERVING,
    ];

    public const SOURCE_APP = 'app';
    public const SOURCE_WEB = 'web';
    public const SOURCE_WALK_IN = 'walk_in';

    public const PRIORITY_REASONS = ['elderly', 'disability', 'pregnant', 'other'];

    protected $fillable = [
        'location_id',
        'service_id',
        'queue_date',
        'number',
        'code',
        'public_token',
        'source',
        'user_id',
        'guest_id',
        'guest_name',
        'guest_phone',
        'is_priority',
        'priority_reason',
        'status',
        'counter_id',
        'call_count',
        'taken_at',
        'first_called_at',
        'last_called_at',
        'serving_started_at',
        'finished_at',
        'near_notified_at',
        'rating',
        'rating_comment',
        'rated_at',
    ];

    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'number' => 'integer',
            'is_priority' => 'boolean',
            'call_count' => 'integer',
            'taken_at' => 'datetime',
            'first_called_at' => 'datetime',
            'last_called_at' => 'datetime',
            'serving_started_at' => 'datetime',
            'finished_at' => 'datetime',
            'near_notified_at' => 'datetime',
            'rating' => 'integer',
            'rated_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function counter(): BelongsTo
    {
        return $this->belongsTo(Counter::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeForToday(Builder $query): Builder
    {
        return $query->whereDate('queue_date', today());
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }
}