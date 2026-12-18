<?php

namespace Tests\Feature\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketActionsTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    private User $staff;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->service = Service::factory()->create([
            'location_id' => $this->location->id,
            'prefix' => 'A',
            'max_recalls' => 2,
        ]);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->counter = Counter::factory()->openBy($this->staff)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 1',
        ]);

        $this->asUser($this->staff);
    }

    private function calledTicket(?Counter $counter = null): Ticket
    {
        return Ticket::factory()->forService($this->service)->called($counter ?? $this->counter)->create();
    }

    private function act(Ticket $ticket, string $action)
    {
        return $this->postJson("/api/staff/tickets/{$ticket->id}/{$action}");
    }

    public function test_recall_is_limited_by_max_recalls(): void
    {
        $ticket = $this->calledTicket();

        $this->act($ticket, 'recall')
            ->assertOk()
            ->assertJsonPath('message', 'Memanggil ulang A001 ke Loket 1.')
            ->assertJsonPath('data.call_count', 2);

        $this->act($ticket, 'recall')->assertOk()->assertJsonPath('data.call_count', 3);

        $this->act($ticket, 'recall')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Sudah dipanggil 3 kali. Tandai tidak hadir bila pelanggan tidak datang.');
    }

    public function test_ticket_is_served_then_finished(): void
    {
        $ticket = $this->calledTicket();

        $this->act($ticket, 'start')
            ->assertOk()
            ->assertJsonPath('message', 'Mulai melayani A001.')
            ->assertJsonPath('data.status', 'serving');

        $this->act($ticket, 'finish')
            ->assertOk()
            ->assertJsonPath('message', 'Layanan A001 selesai.')
            ->assertJsonPath('data.status', 'done');

        $ticket->refresh();
        $this->assertNotNull($ticket->serving_started_at);
        $this->assertNotNull($ticket->finished_at);
    }

    public function test_absent_customer_is_marked_no_show_and_counter_becomes_free(): void
    {
        $ticket = $this->calledTicket();

        $this->act($ticket, 'no-show')
            ->assertOk()
            ->assertJsonPath('message', 'A001 ditandai tidak hadir.')
            ->assertJsonPath('data.status', 'no_show');

        $this->postJson("/api/staff/counters/{$this->counter->id}/call-next")
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_actions_must_follow_status_order(): void
    {
        $ticket = $this->calledTicket();

        $this->act($ticket, 'finish')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Status antrean tidak sesuai untuk aksi ini.');

        $waiting = Ticket::factory()->forService($this->service)->create();

        $this->act($waiting, 'start')->assertStatus(409);
    }

    public function test_ticket_at_other_staff_counter_is_forbidden(): void
    {
        $sari = User::factory()->staff()->create();
        $this->location->staff()->attach($sari->id, ['created_at' => now()]);
        $loket2 = Counter::factory()->openBy($sari)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 2',
        ]);
        $ticket = $this->calledTicket($loket2);

        $this->act($ticket, 'recall')
            ->assertForbidden()
            ->assertJsonPath('message', 'Antrean ini bukan di loket Anda.');
    }

    public function test_ticket_of_unassigned_location_returns_404(): void
    {
        $otherService = Service::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
        ]);
        $ticket = Ticket::factory()->forService($otherService)->create();

        $this->act($ticket, 'start')->assertNotFound();
    }
}