<?php

namespace Tests\Feature\Queue;

use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MyTicketsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_sees_own_tickets_newest_first(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $service = Service::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
            'prefix' => 'A',
        ]);
        $customer = User::factory()->create();

        Ticket::factory()->forService($service)->forUser($customer)->done()->create([
            'queue_date' => '2026-12-13',
        ]);
        $today = Ticket::factory()->forService($service)->forUser($customer)->create();
        Ticket::factory()->forService($service)->forUser(User::factory()->create())->create();

        $this->asUser($customer);

        $this->getJson('/api/me/tickets')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $today->id)
            ->assertJsonPath('data.0.status', 'waiting')
            ->assertJsonPath('data.1.queue_date', '2026-12-13')
            ->assertJsonPath('data.1.status', 'done');
    }

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/me/tickets')->assertUnauthorized();
    }
}