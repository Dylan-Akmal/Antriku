<?php

namespace Tests\Feature\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkPriorityTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->service = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
        $this->staff = User::factory()->staff()->create();
        $location->staff()->attach($this->staff->id, ['created_at' => now()]);

        $this->asUser($this->staff);
    }

    private function mark(Ticket $ticket, array $body)
    {
        return $this->postJson("/api/staff/tickets/{$ticket->id}/priority", $body);
    }

    public function test_waiting_ticket_becomes_priority(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->create();
        $reason = Ticket::PRIORITY_REASONS[0];

        $this->mark($ticket, ['priority_reason' => $reason])
            ->assertOk()
            ->assertJsonPath('message', 'A001 dijadikan antrean prioritas.')
            ->assertJsonPath('data.is_priority', true)
            ->assertJsonPath('data.priority_reason', $reason);
    }

    public function test_only_waiting_ticket_can_become_priority(): void
    {
        $counter = Counter::factory()->openBy($this->staff)->create([
            'location_id' => $this->service->location_id,
        ]);
        $ticket = Ticket::factory()->forService($this->service)->called($counter)->create();

        $this->mark($ticket, ['priority_reason' => Ticket::PRIORITY_REASONS[0]])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Hanya antrean yang masih menunggu yang bisa dijadikan prioritas.');
    }

    public function test_reason_is_required(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->create();

        $this->mark($ticket, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority_reason' => 'Alasan prioritas wajib dipilih.']);
    }

    public function test_ticket_of_unassigned_location_returns_404(): void
    {
        $otherService = Service::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
        ]);
        $ticket = Ticket::factory()->forService($otherService)->create();

        $this->mark($ticket, ['priority_reason' => Ticket::PRIORITY_REASONS[0]])->assertNotFound();
    }
}