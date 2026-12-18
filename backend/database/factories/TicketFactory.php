<?php

namespace Database\Factories;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Ticket>
 *
 * Buat tiket satu per satu (tanpa ->count()) agar nomor urutnya tidak bentrok.
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'location_id' => fn () => Location::factory()->create()->id,
            'service_id' => fn (array $attributes) => Service::factory()->create([
                'location_id' => $attributes['location_id'],
            ])->id,
            'queue_date' => today()->toDateString(),
            'number' => fn (array $attributes) => (int) Ticket::query()
                ->where('service_id', $attributes['service_id'])
                ->whereDate('queue_date', $attributes['queue_date'])
                ->max('number') + 1,
            'code' => fn (array $attributes) => Service::withTrashed()->find($attributes['service_id'])->prefix
                .str_pad((string) $attributes['number'], 3, '0', STR_PAD_LEFT),
            'public_token' => fn () => Str::random(32),
            'source' => 'web',
            'guest_id' => fn () => (string) Str::uuid(),
            'guest_name' => fn () => $this->faker->firstName(),
            'is_priority' => false,
            'status' => Ticket::STATUS_WAITING,
            'call_count' => 0,
            'taken_at' => now(),
        ];
    }

    /**
     * Samakan penghitung harian dengan nomor tiket yang dibuat factory,
     * supaya nomor dari TicketIssuer berikutnya tidak bentrok.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Ticket $ticket) {
            $date = Carbon::parse($ticket->queue_date)->toDateString();

            DB::table('service_daily_counters')->insertOrIgnore([
                'service_id' => $ticket->service_id,
                'queue_date' => $date,
                'last_number' => 0,
                'regular_streak' => 0,
            ]);

            DB::table('service_daily_counters')
                ->where('service_id', $ticket->service_id)
                ->where('queue_date', $date)
                ->where('last_number', '<', $ticket->number)
                ->update(['last_number' => $ticket->number]);
        });
    }

    public function forService(Service $service): static
    {
        return $this->state(fn () => [
            'location_id' => $service->location_id,
            'service_id' => $service->id,
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->id,
            'guest_id' => null,
            'guest_name' => null,
        ]);
    }

    public function priority(): static
    {
        return $this->state(fn () => ['is_priority' => true]);
    }

    public function called(Counter $counter): static
    {
        return $this->state(fn () => [
            'status' => Ticket::STATUS_CALLED,
            'counter_id' => $counter->id,
            'call_count' => 1,
            'first_called_at' => now(),
            'last_called_at' => now(),
        ]);
    }

    public function serving(Counter $counter): static
    {
        return $this->state(fn () => [
            'status' => Ticket::STATUS_SERVING,
            'counter_id' => $counter->id,
            'call_count' => 1,
            'first_called_at' => now()->subMinute(),
            'last_called_at' => now()->subMinute(),
            'serving_started_at' => now(),
        ]);
    }

    public function done(int $minutes = 10, ?Counter $counter = null): static
    {
        return $this->state(fn () => [
            'status' => Ticket::STATUS_DONE,
            'counter_id' => $counter?->id,
            'call_count' => 1,
            'first_called_at' => now()->subMinutes($minutes + 1),
            'last_called_at' => now()->subMinutes($minutes + 1),
            'serving_started_at' => now()->subMinutes($minutes),
            'finished_at' => now(),
        ]);
    }
}