<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class Location extends Model
{
    use HasFactory;
    
    public const CATEGORIES = ['clinic', 'barbershop', 'campus', 'workshop', 'restaurant', 'other'];

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'category',
        'address',
        'city',
        'unit_label',
        'is_paused',
        'pause_reason',
    ];

    protected $attributes = [
        'is_paused' => false,
        'unit_label' => 'Loket',
    ];

    protected function casts(): array
    {
        return [
            'is_paused' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function hours(): HasMany
    {
        return $this->hasMany(LocationHour::class)->orderBy('day_of_week');
    }

    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'location_staff')
            ->withPivot('created_at');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('sort_order');
    }

    public function counters(): HasMany
    {
        return $this->hasMany(Counter::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function reservations(): HasManyThrough
    {
        return $this->hasManyThrough(CounterReservation::class, Counter::class);
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('owner_id', $user->id);
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $inner) use ($user) {
            $inner->where('owner_id', $user->id)
                ->orWhereHas('staff', fn (Builder $staff) => $staff->where('users.id', $user->id));
        });
    }

    /**
     * Tempat milik orang lain diperlakukan seperti tidak ada (404), bukan 403.
     */
    public function ensureOwnedBy(User $user): static
    {
        abort_unless($this->owner_id === $user->id, 404);

        return $this;
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tempat';
        $slug = $base;
        $suffix = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}