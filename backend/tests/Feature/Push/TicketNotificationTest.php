<?php

namespace Tests\Feature\Push;

use App\Models\Counter;
use App\Models\DeviceToken;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Push\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\Support\FakePushSender;
use Tests\TestCase;

class TicketNotificationTest extends TestCase
{
    use RefreshDatabase;

    private FakePushSender $push;

    private Location $location;

    private Service $service;

    private User $staff;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // Senin

        $this->push = new FakePushSender;
        $this->app->instance(PushSender::class, $this->push);

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
            'slug' => 'klinik-sehat',
        ]);
        $this->service = Service::factory()->create([
            'location_id' => $this->location->id,
            'prefix' => 'A',
            'default_service_minutes' => 10,
            'notify_before_count' => 2,
            'notify_before_minutes' => 1,
        ]);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->counter = Counter::factory()->openBy($this->staff)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 1',
        ]);
        $this->counter->services()->attach($this->service->id);
    }

    private function deviceFor(Ticket $ticket, string $token): void
    {
        DeviceToken::query()->forceCreate([
            'token' => $token,
            'user_id' => $ticket->user_id,
            'guest_id' => $ticket->guest_id,
            'platform' => 'android',
            'last_seen_at' => now(),
        ]);
    }

    private function callNext()
    {
        $this->asUser($this->staff);

        return $this->postJson("/api/staff/counters/{$this->counter->id}/call-next")->assertOk();
    }

    public function test_called_ticket_holder_gets_push(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->create();
        $this->deviceFor($ticket, 'tok-sari');

        $this->callNext();

        $this->assertCount(1, $this->push->messages);
        $this->assertSame(['tok-sari'], $this->push->messages[0]['tokens']);
        $this->assertSame('Giliran Anda!', $this->push->messages[0]['title']);
        $this->assertSame('Nomor A001 silakan ke Loket 1.', $this->push->messages[0]['body']);
        $this->assertSame('ticket_called', $this->push->messages[0]['data']['type']);
    }

    public function test_recall_sends_push_again(): void
    {
        $ticket = Ticket::factory()->forService($this->service)->called($this->counter)->create();
        $this->deviceFor($ticket, 'tok-sari');
        $this->asUser($this->staff);

        $this->postJson("/api/staff/tickets/{$ticket->id}/recall")->assertOk();

        $this->assertCount(1, $this->push->messages);
        $this->assertSame('Giliran Anda!', $this->push->messages[0]['title']);
    }

    public function test_near_turn_is_sent_once_by_people_ahead(): void
    {
        $first = Ticket::factory()->forService($this->service)->create();
        Ticket::factory()->forService($this->service)->create();
        Ticket::factory()->forService($this->service)->create();
        $fourth = Ticket::factory()->forService($this->service)->create();
        $this->deviceFor($fourth, 'tok-empat');

        $this->callNext(); // A001 dipanggil, A004 kini tinggal 2 orang lagi

        $this->assertCount(1, $this->push->messages);
        $this->assertSame('Sebentar lagi giliran Anda', $this->push->messages[0]['title']);
        $this->assertSame('Nomor A004: 2 orang lagi, sekitar 20 menit.', $this->push->messages[0]['body']);
        $this->assertNotNull($fourth->fresh()->near_notified_at);

        $first->forceFill(['status' => Ticket::STATUS_DONE])->save();
        $this->callNext(); // A002 dipanggil, A004 tidak dikirimi lagi

        $this->assertCount(1, $this->push->messages);
    }

    public function test_near_turn_by_estimated_minutes(): void
    {
        $this->service->update(['notify_before_count' => 0, 'notify_before_minutes' => 15]);

        Ticket::factory()->forService($this->service)->create();
        $second = Ticket::factory()->forService($this->service)->create();
        $this->deviceFor($second, 'tok-dua');

        // Tiket baru mengubah antrean dan memicu pengecekan.
        $this->postJson(
            '/api/locations/klinik-sehat/tickets',
            ['service_id' => $this->service->id, 'guest_name' => 'Tamu'],
            ['X-Guest-Id' => (string) Str::uuid()],
        )->assertCreated();

        $this->assertCount(1, $this->push->messages);
        $this->assertSame(['tok-dua'], $this->push->messages[0]['tokens']);
        $this->assertSame('Nomor A002: 1 orang lagi, sekitar 10 menit.', $this->push->messages[0]['body']);
    }

    public function test_walk_in_ticket_without_device_sends_nothing(): void
    {
        $this->asUser($this->staff);

        $this->postJson("/api/staff/locations/{$this->location->id}/tickets", [
            'service_id' => $this->service->id,
            'guest_name' => 'Pak Budi',
        ])->assertCreated();

        $this->callNext();

        $this->assertSame([], $this->push->messages);
    }

    public function test_customer_ticket_uses_account_devices(): void
    {
        $customer = User::factory()->create();
        $ticket = Ticket::factory()->forService($this->service)->forUser($customer)->create();
        $this->deviceFor($ticket, 'tok-leeah');

        $this->callNext();

        $this->assertSame(['tok-leeah'], $this->push->messages[0]['tokens']);
    }
}