<?php

namespace Tests\Feature\Staff;

use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WalkInTicketTest extends TestCase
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
        $this->service = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'A']);

        $staff = User::factory()->staff()->create();
        $this->location->staff()->attach($staff->id, ['created_at' => now()]);
        $this->asUser($staff);
    }

    private function issue(array $overrides = [], ?Location $location = null)
    {
        return $this->postJson(
            '/api/staff/locations/'.($location ?? $this->location)->id.'/tickets',
            array_merge(['service_id' => $this->service->id, 'guest_name' => 'Pak Budi'], $overrides),
        );
    }

    public function test_staff_issues_walk_in_ticket(): void
    {
        $response = $this->issue(['guest_phone' => '081211112222'])
            ->assertCreated()
            ->assertJsonPath('message', 'Tiket A001 dibuat.')
            ->assertJsonPath('data.source', 'walk_in')
            ->assertJsonPath('data.guest_name', 'Pak Budi')
            ->assertJsonPath('data.is_priority', false);

        $this->assertSame(32, strlen($response->json('data.public_token')));
    }

    public function test_many_walk_in_tickets_are_allowed(): void
    {
        $this->issue()->assertCreated();
        $this->issue(['guest_name' => 'Bu Ani'])->assertCreated()->assertJsonPath('data.code', 'A002');
    }

    public function test_priority_walk_in_ticket_stores_reason(): void
    {
        $reason = Ticket::PRIORITY_REASONS[0];

        $this->issue(['is_priority' => true, 'priority_reason' => $reason])
            ->assertCreated()
            ->assertJsonPath('data.is_priority', true)
            ->assertJsonPath('data.priority_reason', $reason);
    }

    public function test_priority_requires_a_valid_reason(): void
    {
        $this->issue(['is_priority' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority_reason' => 'Alasan prioritas wajib dipilih.']);

        $this->issue(['is_priority' => true, 'priority_reason' => 'bosan-menunggu'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority_reason']);
    }

    public function test_closed_location_rejects_walk_in(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 10:00:00')); // Minggu

        $this->issue()
            ->assertStatus(409)
            ->assertJsonPath('message', 'Tempat ini sedang tutup.');
    }

    public function test_unassigned_location_returns_404(): void
    {
        $other = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);

        $this->issue([], $other)->assertNotFound();
    }

    public function test_customer_cannot_issue_walk_in(): void
    {
        $this->asUser(User::factory()->create());

        $this->issue()->assertForbidden();
    }

    public function test_service_from_other_location_is_rejected(): void
    {
        $foreign = Service::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
        ]);

        $this->issue(['service_id' => $foreign->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id' => 'Layanan tidak tersedia di tempat ini.']);
    }
}