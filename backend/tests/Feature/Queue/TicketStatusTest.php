<?php

namespace Tests\Feature\Queue;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TicketStatusTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // Senin

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);

        $this->service = Service::factory()->create([
            'location_id' => $this->location->id,
            'prefix' => 'A',
            'default_service_minutes' => 10,
            'priority_interval' => 3,
        ]);
    }

    private function waiting(bool $priority = false): Ticket
    {
        $factory = Ticket::factory()->forService($this->service);

        return ($priority ? $factory->priority() : $factory)->create();
    }

    private function openCounter(string $name): Counter
    {
        $counter = Counter::factory()
            ->openBy(User::factory()->staff()->create())
            ->create(['location_id' => $this->location->id, 'name' => $name]);
        $counter->services()->attach($this->service->id);

        return $counter;
    }

    private function showTicket(Ticket $ticket)
    {
        return $this->getJson("/api/tickets/{$ticket->public_token}");
    }

    public function test_waiting_ticket_shows_position_and_eta(): void
    {
        $this->waiting();
        $this->waiting();
        $ticket = $this->waiting();

        $this->showTicket($ticket)
            ->assertOk()
            ->assertJsonPath('data.code', 'A003')
            ->assertJsonPath('queue.people_ahead', 2)
            ->assertJsonPath('queue.open_counters', 0)
            ->assertJsonPath('queue.eta_minutes', 20)
            ->assertJsonPath('queue.estimated_call_at', '2026-12-14T10:20:00+07:00');
    }

    public function test_eta_is_shared_between_open_counters(): void
    {
        $this->openCounter('Loket 1');
        $this->openCounter('Loket 2');
        $closed = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 3']);
        $closed->services()->attach($this->service->id);

        $this->waiting();
        $this->waiting();
        $ticket = $this->waiting();

        $this->showTicket($ticket)
            ->assertJsonPath('queue.open_counters', 2)
            ->assertJsonPath('queue.eta_minutes', 10);
    }

    public function test_eta_uses_average_of_finished_tickets(): void
    {
        foreach ([4, 6, 8] as $minutes) {
            Ticket::factory()->forService($this->service)->done($minutes)->create();
        }

        $this->waiting();
        $this->waiting();
        $ticket = $this->waiting();

        $this->showTicket($ticket)
            ->assertJsonPath('queue.people_ahead', 2)
            ->assertJsonPath('queue.eta_minutes', 12);
    }

    public function test_priority_ticket_is_interleaved_after_regular_ones(): void
    {
        $this->waiting();
        $this->waiting();
        $this->waiting();
        $fourth = $this->waiting();
        $priority = $this->waiting(priority: true);

        $this->showTicket($priority)->assertJsonPath('queue.people_ahead', 3);
        $this->showTicket($fourth)->assertJsonPath('queue.people_ahead', 4);
    }

    public function test_priority_goes_first_when_regular_streak_is_reached(): void
    {
        $this->waiting();
        $this->waiting();
        $priority = $this->waiting(priority: true);

        DB::table('service_daily_counters')->updateOrInsert(
            ['service_id' => $this->service->id, 'queue_date' => '2026-12-14'],
            ['regular_streak' => 3],
        );

        $this->showTicket($priority)
            ->assertJsonPath('queue.people_ahead', 0)
            ->assertJsonPath('queue.eta_minutes', 0);
    }

    public function test_called_ticket_shows_counter_and_no_eta(): void
    {
        $counter = $this->openCounter('Loket 1');
        $ticket = Ticket::factory()->forService($this->service)->called($counter)->create();

        $this->showTicket($ticket)
            ->assertJsonPath('data.status', 'called')
            ->assertJsonPath('data.counter.name', 'Loket 1')
            ->assertJsonPath('queue.people_ahead', null)
            ->assertJsonPath('queue.eta_minutes', null)
            ->assertJsonPath('queue.now_serving.0.code', $ticket->code)
            ->assertJsonPath('queue.now_serving.0.counter', 'Loket 1');
    }

    public function test_unknown_token_returns_404(): void
    {
        $this->getJson('/api/tickets/'.str_repeat('x', 32))
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }
}