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

class RateTicketTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $this->service = Service::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
            'prefix' => 'A',
        ]);
    }

    private function rate(Ticket $ticket, array $body)
    {
        return $this->postJson("/api/tickets/{$ticket->public_token}/rating", $body);
    }

    public function test_finished_ticket_can_be_rated(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->done()->create();

        $this->rate($ticket, ['rating' => 5, 'comment' => 'Pelayanan cepat'])
            ->assertOk()
            ->assertJsonPath('message', 'Terima kasih atas penilaian Anda.')
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.rating_comment', 'Pelayanan cepat');

        $this->assertNotNull($ticket->fresh()->rated_at);
    }

    public function test_only_finished_ticket_can_be_rated(): void
    {
        $counter = Counter::factory()->create(['location_id' => $this->service->location_id]);
        $ticket = Ticket::factory()->forService($this->service)->serving($counter)->create();

        $this->rate($ticket, ['rating' => 4])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Hanya antrean yang sudah selesai yang bisa dinilai.');
    }

    public function test_ticket_can_only_be_rated_once(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->done()->create();
        $this->rate($ticket, ['rating' => 5])->assertOk();

        $this->rate($ticket, ['rating' => 1])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Antrean ini sudah dinilai.');

        $this->assertSame(5, (int) $ticket->fresh()->rating);
    }

    public function test_rating_must_be_between_one_and_five(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->done()->create();

        $this->rate($ticket, ['rating' => 6])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating']);

        $this->rate($ticket, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rating']);
    }

    public function test_rating_window_is_seven_days(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->done()->create();

        $this->travelTo(Carbon::parse('2026-12-22 10:00:00'));

        $this->rate($ticket, ['rating' => 5])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Batas waktu penilaian sudah lewat.');
    }

    public function test_unknown_token_returns_404(): void
    {
        $this->postJson('/api/tickets/'.str_repeat('x', 32).'/rating', ['rating' => 5])
            ->assertNotFound();
    }
}