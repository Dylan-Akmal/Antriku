<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'location_id',
        'name',
        'prefix',
        'daily_quota',
        'max_recalls',
        'priority_interval',
        'notify_before_count',
        'notify_before_minutes',
        'default_service_minutes',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'daily_quota' => 'integer',
            'max_recalls' => 'integer',
            'priority_interval' => 'integer',
            'notify_before_count' => 'integer',
            'notify_before_minutes' => 'integer',
            'default_service_minutes' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function counters(): BelongsToMany
    {
        return $this->belongsToMany(Counter::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function dailyCounters(): HasMany
    {
        return $this->hasMany(ServiceDailyCounter::class);
    }
}