<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use HasFactory, SoftDeletes;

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

    /**
     * Sama dengan nilai bawaan kolom di migration, agar respons langsung lengkap setelah dibuat.
     */
    protected $attributes = [
        'daily_quota' => 100,
        'max_recalls' => 3,
        'priority_interval' => 3,
        'notify_before_count' => 3,
        'notify_before_minutes' => 10,
        'default_service_minutes' => 10,
        'is_active' => true,
        'sort_order' => 0,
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

    public function ensureOwnedBy(User $user): static
    {
        $this->location->ensureOwnedBy($user);

        return $this;
    }
}