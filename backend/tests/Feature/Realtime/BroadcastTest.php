<?php

namespace Tests\Feature\Realtime;

use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Events\TicketStatusChanged;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class BroadcastTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    private User $staff;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // Senin
        Event::fake([TicketCalled::class, QueueUpdated::class, TicketStatusChanged::class]);

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
            'slug' => 'klinik-sehat',
        ]);
        $this->service = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'A']);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->counter = Counter::factory()->openBy($this->staff)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 1',
        ]);
        $this->counter->services()->attach($this->service->id);
    }

    public function test_taking_ticket_broadcasts_status_and_queue(): void
    {
        $token = $this->postJson(
            '/api/locations/klinik-sehat/tickets',
            ['service_id' => $this->service->id, 'guest_name' => 'Sari'],
            ['X-Guest-Id' => (string) Str::uuid()],
        )->assertCreated()->json('data.public_token');

        Event::assertDispatched(TicketStatusChanged::class, fn ($event) => $event->publicToken === $token
            && $event->payload['status'] === 'waiting');

        Event::assertDispatched(QueueUpdated::class, fn ($event) => $event->locationId === $this->location->id
            && $event->payload['services'][0]['waiting_count'] === 1);
    }

    public function test_call_next_announces_ticket_on_location_channel(): void
    {
        Ticket::factory()->forService($this->service)->create();
        $this->asUser($this->staff);

        $this->postJson("/api/staff/counters/{$this->counter->id}/call-next")->assertOk();

        Event::assertDispatched(TicketCalled::class, fn ($event) => $event->locationId === $this->location->id
            && $event->payload['ticket']['code'] === 'A001'
            && $event->payload['counter']['name'] === 'Loket 1'
            && $event->payload['call_count'] === 1);

        Event::assertDispatched(QueueUpdated::class, fn ($event) => $event->payload['now_serving'][0]['code'] === 'A001'
            && $event->payload['services'][0]['waiting_count'] === 0);
    }

    public function test_recall_announces_the_ticket_again(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->called($this->counter)->create();
        $this->asUser($this->staff);

        $this->postJson("/api/staff/tickets/{$ticket->id}/recall")->assertOk();

        Event::assertDispatched(TicketCalled::class, fn ($event) => $event->payload['call_count'] === 2);
    }

    public function test_finish_updates_ticket_channel(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->serving($this->counter)->create();
        $this->asUser($this->staff);

        $this->postJson("/api/staff/tickets/{$ticket->id}/finish")->assertOk();

        Event::assertDispatched(TicketStatusChanged::class, fn ($event) => $event->publicToken === $ticket->public_token
            && $event->payload['status'] === 'done');
    }

    public function test_cancel_and_counter_pause_update_queue(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->create();

        $this->postJson("/api/tickets/{$ticket->public_token}/cancel")->assertOk();

        $this->asUser($this->staff);
        $this->postJson("/api/staff/counters/{$this->counter->id}/pause")->assertOk();

        Event::assertDispatched(TicketStatusChanged::class, fn ($event) => $event->payload['status'] === 'cancelled');
        Event::assertDispatchedTimes(QueueUpdated::class, 2);
    }

    public function test_events_use_expected_channels_and_names(): void
    {
        $called = new TicketCalled(5, []);
        $this->assertSame('locations.5', $called->broadcastOn()[0]->name);
        $this->assertSame('ticket.called', $called->broadcastAs());

        $queue = new QueueUpdated(5, []);
        $this->assertSame('locations.5', $queue->broadcastOn()[0]->name);
        $this->assertSame('queue.updated', $queue->broadcastAs());

        $status = new TicketStatusChanged('abc', []);
        $this->assertSame('tickets.abc', $status->broadcastOn()[0]->name);
        $this->assertSame('ticket.status', $status->broadcastAs());
    }
}