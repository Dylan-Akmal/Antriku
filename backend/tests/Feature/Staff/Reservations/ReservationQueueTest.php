<?php

namespace Tests\Feature\Staff\Reservations;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationQueueTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    private User $staff;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 13:30:00')); // Senin, di tengah reservasi

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->service = Service::factory()->create([
            'location_id' => $this->location->id,
            'prefix' => 'A',
            'default_service_minutes' => 10,
        ]);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->counter = Counter::factory()->openBy($this->staff)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 1',
        ]);
        $this->counter->services()->attach($this->service->id);
    }

    private function reserve(Counter $counter, string $status = CounterReservation::STATUS_BOOKED): CounterReservation
    {
        return CounterReservation::query()->forceCreate([
            'counter_id' => $counter->id,
            'created_by' => $this->staff->id,
            'reserved_date' => '2026-12-14',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'customer_name' => 'Ibu Rina',
            'status' => $status,
        ]);
    }

    public function test_reserved_counter_cannot_call_next(): void
    {
        $this->reserve($this->counter);
        Ticket::factory()->forService($this->service)->create();
        $this->asUser($this->staff);

        $this->postJson("/api/staff/counters/{$this->counter->id}/call-next")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Loket sedang dipakai untuk reservasi sampai 15:00.');
    }

    public function test_counter_can_call_again_after_reservation_completes(): void
    {
        $this->reserve($this->counter, CounterReservation::STATUS_COMPLETED);
        Ticket::factory()->forService($this->service)->create();
        $this->asUser($this->staff);

        $this->postJson("/api/staff/counters/{$this->counter->id}/call-next")
            ->assertOk()
            ->assertJsonPath('data.status', 'called');
    }

    public function test_eta_ignores_reserved_counter(): void
    {
        $sari = User::factory()->staff()->create();
        $this->location->staff()->attach($sari->id, ['created_at' => now()]);
        $loket2 = Counter::factory()->openBy($sari)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 2',
        ]);
        $loket2->services()->attach($this->service->id);
        $this->reserve($loket2);

        Ticket::factory()->forService($this->service)->create();
        Ticket::factory()->forService($this->service)->create();
        $ticket = Ticket::factory()->forService($this->service)->create();

        $this->getJson("/api/tickets/{$ticket->public_token}")
            ->assertJsonPath('queue.open_counters', 1)
            ->assertJsonPath('queue.eta_minutes', 20);
    }

    public function test_desk_shows_active_reservation(): void
    {
        $this->reserve($this->counter);
        $this->asUser($this->staff);

        $this->getJson("/api/staff/counters/{$this->counter->id}/desk")
            ->assertOk()
            ->assertJsonPath('active_reservation.customer_name', 'Ibu Rina')
            ->assertJsonPath('active_reservation.end_time', '15:00');
    }
}