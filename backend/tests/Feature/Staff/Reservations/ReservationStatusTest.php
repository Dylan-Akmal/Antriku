<?php

namespace Tests\Feature\Staff\Reservations;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationStatusTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Counter $counter;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 09:00:00')); // Senin

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->counter = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 1']);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->asUser($this->staff);
    }

    private function reservation(string $date = '2026-12-14', string $start = '13:00:00', string $end = '15:00:00'): CounterReservation
    {
        return CounterReservation::query()->forceCreate([
            'counter_id' => $this->counter->id,
            'created_by' => $this->staff->id,
            'reserved_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'customer_name' => 'Ibu Rina',
            'status' => CounterReservation::STATUS_BOOKED,
        ]);
    }

    private function act(CounterReservation $reservation, string $action)
    {
        return $this->postJson("/api/staff/reservations/{$reservation->id}/{$action}");
    }

    public function test_check_in_then_complete(): void
    {
        $reservation = $this->reservation();

        $this->act($reservation, 'check-in')
            ->assertOk()
            ->assertJsonPath('message', 'Pelanggan reservasi sudah hadir.')
            ->assertJsonPath('data.status', 'checked_in');

        $this->assertNotNull($reservation->fresh()->checked_in_at);

        $this->act($reservation, 'complete')
            ->assertOk()
            ->assertJsonPath('message', 'Reservasi selesai.')
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_booked_reservation_can_be_cancelled(): void
    {
        $this->act($this->reservation(), 'cancel')
            ->assertOk()
            ->assertJsonPath('message', 'Reservasi dibatalkan.')
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_check_in_only_on_reservation_day(): void
    {
        $this->act($this->reservation('2026-12-15'), 'check-in')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Check-in hanya bisa dilakukan pada hari reservasi.');
    }

    public function test_no_show_only_after_start_time(): void
    {
        $reservation = $this->reservation();

        $this->act($reservation, 'no-show')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Jam mulai reservasi belum lewat.');

        $this->travelTo(Carbon::parse('2026-12-14 13:05:00'));

        $this->act($reservation, 'no-show')
            ->assertOk()
            ->assertJsonPath('data.status', 'no_show');
    }

    public function test_actions_must_follow_status_order(): void
    {
        $this->act($this->reservation(), 'complete')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Status reservasi tidak sesuai untuk aksi ini.');
    }

    public function test_reservation_of_unassigned_location_returns_404(): void
    {
        $reservation = $this->reservation();
        $this->asUser(User::factory()->staff()->create());

        $this->act($reservation, 'cancel')->assertNotFound();
    }

    public function test_list_shows_reservations_of_given_date(): void
    {
        $this->reservation('2026-12-14', '13:00:00', '15:00:00');
        $this->reservation('2026-12-14', '09:00:00', '10:00:00');
        $this->reservation('2026-12-15', '09:00:00', '10:00:00');

        $this->getJson("/api/staff/locations/{$this->location->id}/reservations")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.start_time', '09:00')
            ->assertJsonPath('data.1.start_time', '13:00');

        $this->getJson("/api/staff/locations/{$this->location->id}/reservations?date=2026-12-15")
            ->assertJsonCount(1, 'data');
    }
}