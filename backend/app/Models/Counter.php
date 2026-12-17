<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Counter extends Model
{
    use HasFactory;

    public const STATUS_CLOSED = 'closed';
    public const STATUS_OPEN = 'open';
    public const STATUS_PAUSED = 'paused';

    protected $fillable = [
        'location_id',
        'name',
        'status',
        'current_staff_id',
        'opened_at',
    ];

    protected $attributes = [
        'status' => self::STATUS_CLOSED,
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function currentStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'current_staff_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(CounterReservation::class);
    }

    public function ensureOwnedBy(User $user): static
    {
        $this->location->ensureOwnedBy($user);

        return $this;
    }
}