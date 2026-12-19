<?php

namespace Tests\Feature\Queue;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExpireStaleQueueTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-15 00:05:00')); // Selasa dini hari

        $this->location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->service = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'A']);
        $this->staff = User::factory()->staff()->create();
    }

    private function counterOpenedAt(string $openedAt, ?User $staff = null): Counter
    {
        $counter = Counter::factory()->openBy($staff ?? $this->staff)->create(['location_id' => $this->location->id]);
        $counter->forceFill(['opened_at' => $openedAt])->save();

        return $counter;
    }

    public function test_active_tickets_from_previous_days_expire(): void
    {
        $counter = $this->counterOpenedAt('2026-12-14 08:00:00');
        $yesterday = ['queue_date' => '2026-12-14'];

        $waiting = Ticket::factory()->forService($this->service)->create($yesterday);
        $called = Ticket::factory()->forService($this->service)->called($counter)->create($yesterday);
        $serving = Ticket::factory()->forService($this->service)->serving($counter)->create($yesterday);
        $done = Ticket::factory()->forService($this->service)->done()->create($yesterday);
        $today = Ticket::factory()->forService($this->service)->create();

        $this->artisan('tickets:expire')
            ->expectsOutputToContain('3 tiket kedaluwarsa')
            ->assertSuccessful();

        foreach ([$waiting, $called, $serving] as $ticket) {
            $this->assertSame(Ticket::STATUS_EXPIRED, $ticket->fresh()->status);
            $this->assertNotNull($ticket->fresh()->finished_at);
        }
        $this->assertSame(Ticket::STATUS_DONE, $done->fresh()->status);
        $this->assertSame(Ticket::STATUS_WAITING, $today->fresh()->status);
    }

    public function test_counters_left_open_overnight_are_closed(): void
    {
        $stale = $this->counterOpenedAt('2026-12-14 16:00:00');
        $fresh = $this->counterOpenedAt('2026-12-15 00:01:00', User::factory()->staff()->create());

        $this->artisan('tickets:expire')
            ->expectsOutputToContain('1 loket ditutup')
            ->assertSuccessful();

        $this->assertSame(Counter::STATUS_CLOSED, $stale->fresh()->status);
        $this->assertNull($stale->fresh()->current_staff_id);
        $this->assertSame(Counter::STATUS_OPEN, $fresh->fresh()->status);
    }

    public function test_past_reservations_are_closed(): void
    {
        $counter = Counter::factory()->create(['location_id' => $this->location->id]);

        $make = fn (string $date, string $status) => CounterReservation::query()->forceCreate([
            'counter_id' => $counter->id,
            'created_by' => $this->staff->id,
            'reserved_date' => $date,
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'customer_name' => 'Ibu Rina',
            'status' => $status,
        ]);

        $booked = $make('2026-12-14', CounterReservation::STATUS_BOOKED);
        $checkedIn = $make('2026-12-14', CounterReservation::STATUS_CHECKED_IN);
        $upcoming = $make('2026-12-15', CounterReservation::STATUS_BOOKED);

        $this->artisan('tickets:expire')
            ->expectsOutputToContain('2 reservasi ditutup')
            ->assertSuccessful();

        $this->assertSame(CounterReservation::STATUS_NO_SHOW, $booked->fresh()->status);
        $this->assertSame(CounterReservation::STATUS_COMPLETED, $checkedIn->fresh()->status);
        $this->assertSame(CounterReservation::STATUS_BOOKED, $upcoming->fresh()->status);
    }
}