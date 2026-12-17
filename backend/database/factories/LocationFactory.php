<?php

namespace Database\Factories;

use App\Models\Location;
use App\Models\LocationHour;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Klinik '.fake()->unique()->lastName();

        return [
            'owner_id' => User::factory()->owner(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'category' => 'clinic',
            'address' => fake()->streetAddress(),
            'city' => 'Bandung',
            'unit_label' => 'Loket',
            'is_paused' => false,
        ];
    }

    public function withDefaultHours(): static
    {
        return $this->afterCreating(function (Location $location) {
            $location->hours()->createMany(LocationHour::defaults());
        });
    }

    public function paused(string $reason = 'Istirahat'): static
    {
        return $this->state(fn () => [
            'is_paused' => true,
            'pause_reason' => $reason,
        ]);
    }
}