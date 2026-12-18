<?php

namespace Tests\Feature\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CallNextTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    private User $staff;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $this->location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->service = Service::factory()->create([
            'location_id' => $this->location->id,
            'prefix' => 'A',
            'priority_interval' => 2,
        ]);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->counter = Counter::factory()->openBy($this->staff)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 1',
        ]);
        $this->counter->services()->attach($this->service->id);

        $this->asUser($this->staff);
    }

    private function waiting(?Service $service = null, bool $priority = false): Ticket
    {
        $factory = Ticket::factory()->forService($service ?? $this->service);

        return ($priority ? $factory->priority() : $factory)->create();
    }

    private function callNext()
    {
        return $this->postJson("/api/staff/counters/{$this->counter->id}/call-next");
    }

    /** Panggil lalu tandai selesai agar loket kosong lagi; kembalikan kode tiket. */
    private function callAndFinish(): string
    {
        $response = $this->callNext()->assertOk();
        Ticket::find($response->json('data.id'))->forceFill(['status' => Ticket::STATUS_DONE])->save();

        return $response->json('data.code');
    }

    public function test_calls_oldest_waiting_ticket(): void
    {
        $first = $this->waiting();
        $this->waiting();

        $this->callNext()
            ->assertOk()
            ->assertJsonPath('message', 'Memanggil A001 ke Loket 1.')
            ->assertJsonPath('data.status', 'called')
            ->assertJsonPath('data.counter.name', 'Loket 1')
            ->assertJsonPath('data.call_count', 1);

        $this->assertDatabaseHas('tickets', [
            'id' => $first->id,
            'status' => 'called',
            'counter_id' => $this->counter->id,
        ]);
    }

    public function test_cannot_call_while_a_ticket_is_still_active(): void
    {
        Ticket::factory()->forService($this->service)->called($this->counter)->create();
        $this->waiting();

        $this->callNext()
            ->assertStatus(409)
            ->assertJsonPath('message', 'Selesaikan antrean A001 terlebih dahulu.');
    }

    public function test_empty_queue_returns_null(): void
    {
        $this->callNext()
            ->assertOk()
            ->assertJsonPath('data', null)
            ->assertJsonPath('message', 'Tidak ada antrean yang menunggu.');
    }

    public function test_paused_counter_cannot_call(): void
    {
        $this->counter->forceFill(['status' => Counter::STATUS_PAUSED])->save();
        $this->waiting();

        $this->callNext()
            ->assertStatus(409)
            ->assertJsonPath('message', 'Loket sedang dijeda. Lanjutkan loket terlebih dahulu.');
    }

    public function test_priority_is_called_after_interval_regular_tickets(): void
    {
        $this->waiting();
        $this->waiting();
        $this->waiting();
        $this->waiting(priority: true);

        $this->assertSame(
            ['A001', 'A002', 'A004', 'A003'],
            [$this->callAndFinish(), $this->callAndFinish(), $this->callAndFinish(), $this->callAndFinish()],
        );
    }

    public function test_counter_with_many_services_calls_longest_waiting_first(): void
    {
        $farmasi = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'B']);
        $this->counter->services()->attach($farmasi->id);

        $this->waiting($farmasi);
        $this->waiting();

        $this->assertSame(['B001', 'A001'], [$this->callAndFinish(), $this->callAndFinish()]);
    }

    public function test_counter_held_by_other_staff_is_rejected(): void
    {
        $sari = User::factory()->staff()->create();
        $this->location->staff()->attach($sari->id, ['created_at' => now()]);
        $this->asUser($sari);
        $this->waiting();

        $this->callNext()
            ->assertForbidden()
            ->assertJsonPath('message', 'Loket ini tidak sedang Anda pegang.');
    }

    public function test_tickets_from_previous_days_are_ignored(): void
    {
        Ticket::factory()->forService($this->service)->create(['queue_date' => '2026-12-13']);

        $this->callNext()->assertOk()->assertJsonPath('data', null);
    }
}