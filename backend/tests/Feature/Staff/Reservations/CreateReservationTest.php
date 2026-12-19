<?php

namespace Tests\Feature\Staff\Reservations;

use App\Models\Counter;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CreateReservationTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Counter $loket1;

    private Counter $loket2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 09:00:00')); // Senin

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->loket1 = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 1']);
        $this->loket2 = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 2']);

        $staff = User::factory()->staff()->create();
        $this->location->staff()->attach($staff->id, ['created_at' => now()]);
        $this->asUser($staff);
    }

    private function book(array $overrides = [], ?Location $location = null)
    {
        return $this->postJson(
            '/api/staff/locations/'.($location ?? $this->location)->id.'/reservations',
            array_merge([
                'counter_id' => $this->loket1->id,
                'reserved_date' => '2026-12-14',
                'start_time' => '13:00',
                'end_time' => '15:00',
                'customer_name' => 'Ibu Rina',
            ], $overrides),
        );
    }

    public function test_staff_books_a_counter(): void
    {
        $this->book(['customer_phone' => '081277778888', 'notes' => 'Konsultasi panjang'])
            ->assertCreated()
            ->assertJsonPath('message', 'Reservasi dibuat.')
            ->assertJsonPath('data.status', 'booked')
            ->assertJsonPath('data.start_time', '13:00')
            ->assertJsonPath('data.end_time', '15:00')
            ->assertJsonPath('data.counter.name', 'Loket 1');
    }

    public function test_overlapping_time_is_rejected_but_adjacent_is_allowed(): void
    {
        $this->book()->assertCreated();

        $this->book(['start_time' => '14:00', 'end_time' => '16:00'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Loket sudah dipesan pada jam tersebut.');

        $this->book(['start_time' => '15:00', 'end_time' => '16:00'])->assertCreated();
    }

    public function test_other_counter_can_be_booked_at_same_time(): void
    {
        $this->book()->assertCreated();

        $this->book(['counter_id' => $this->loket2->id])->assertCreated();
    }

    public function test_reservation_must_be_within_opening_hours(): void
    {
        $this->book(['start_time' => '16:00', 'end_time' => '18:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['start_time' => 'Reservasi harus di dalam jam buka (08:00–17:00).']);
    }

    public function test_closed_day_is_rejected(): void
    {
        $this->book(['reserved_date' => '2026-12-20']) // Minggu
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reserved_date' => 'Tempat tutup pada tanggal tersebut.']);
    }

    public function test_past_date_is_rejected(): void
    {
        $this->book(['reserved_date' => '2026-12-13'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reserved_date']);
    }

    public function test_end_time_must_be_after_start_time(): void
    {
        $this->book(['start_time' => '15:00', 'end_time' => '13:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['end_time' => 'Jam selesai harus setelah jam mulai.']);
    }

    public function test_counter_from_other_location_is_rejected(): void
    {
        $foreign = Counter::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
        ]);

        $this->book(['counter_id' => $foreign->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['counter_id' => 'Loket tidak ditemukan di tempat ini.']);
    }

    public function test_unassigned_location_returns_404(): void
    {
        $other = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);

        $this->book([], $other)->assertNotFound();
    }
}