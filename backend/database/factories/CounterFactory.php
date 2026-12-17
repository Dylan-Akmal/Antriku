<?php

namespace Database\Factories;

use App\Models\Counter;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Counter>
 */
class CounterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'name' => 'Loket '.fake()->unique()->numberBetween(1, 999),
            'status' => Counter::STATUS_CLOSED,
        ];
    }

    public function openBy(User $staff): static
    {
        return $this->state(fn () => [
            'status' => Counter::STATUS_OPEN,
            'current_staff_id' => $staff->id,
            'opened_at' => now(),
        ]);
    }
}