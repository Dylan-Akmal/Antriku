<?php

namespace Tests\Feature\Queue;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CancelTicketTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
            'slug' => 'klinik-sehat',
        ]);
        $this->service = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
        $this->counter = Counter::factory()
            ->openBy(User::factory()->staff()->create())
            ->create(['location_id' => $location->id]);
    }

    private function cancel(Ticket $ticket)
    {
        return $this->postJson("/api/tickets/{$ticket->public_token}/cancel");
    }

    public function test_waiting_ticket_can_be_cancelled_and_guest_can_take_again(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->create();

        $this->cancel($ticket)
            ->assertOk()
            ->assertJsonPath('message', 'Antrean dibatalkan.')
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'cancelled']);
        $this->assertNotNull($ticket->fresh()->finished_at);

        $this->postJson(
            '/api/locations/klinik-sehat/tickets',
            ['service_id' => $this->service->id, 'guest_name' => 'Tamu'],
            ['X-Guest-Id' => $ticket->guest_id],
        )->assertCreated();
    }

    public function test_called_ticket_can_be_cancelled(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->called($this->counter)->create();

        $this->cancel($ticket)->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_serving_ticket_cannot_be_cancelled(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->serving($this->counter)->create();

        $this->cancel($ticket)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Antrean sedang dilayani dan tidak bisa dibatalkan.');

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'serving']);
    }

    public function test_finished_ticket_cannot_be_cancelled(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->done()->create();

        $this->cancel($ticket)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Antrean ini sudah tidak aktif.');
    }

    public function test_unknown_token_returns_404(): void
    {
        $this->postJson('/api/tickets/'.str_repeat('x', 32).'/cancel')
            ->assertNotFound();
    }
}