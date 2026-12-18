<?php

namespace Tests\Feature\Queue;

use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class TakeTicketTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // Senin, jam buka

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
            'slug' => 'klinik-sehat',
        ]);

        $this->service = Service::factory()->create([
            'location_id' => $this->location->id,
            'name' => 'Poli Umum',
            'prefix' => 'A',
        ]);
    }

    private function guestTake(array $overrides = [], ?string $guestId = null)
    {
        return $this->postJson(
            '/api/locations/klinik-sehat/tickets',
            array_merge(['service_id' => $this->service->id, 'guest_name' => 'Tamu'], $overrides),
            ['X-Guest-Id' => $guestId ?? (string) Str::uuid()],
        );
    }

    public function test_guest_gets_first_number(): void
    {
        $response = $this->guestTake(['guest_name' => '  Leeah  ', 'guest_phone' => '081234567890'])
            ->assertCreated()
            ->assertJsonPath('data.code', 'A001')
            ->assertJsonPath('data.number', 1)
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.source', 'web')
            ->assertJsonPath('data.queue_date', '2026-12-14')
            ->assertJsonPath('data.service.prefix', 'A')
            ->assertJsonPath('data.location.slug', 'klinik-sehat');

        $this->assertSame(32, strlen($response->json('data.public_token')));
        $this->assertDatabaseHas('tickets', [
            'code' => 'A001',
            'guest_name' => 'Leeah',
            'guest_phone' => '081234567890',
            'user_id' => null,
        ]);
    }

    public function test_numbers_continue_per_service(): void
    {
        $this->guestTake();
        $this->guestTake();
        $this->guestTake()->assertJsonPath('data.code', 'A003');

        $farmasi = Service::factory()->create([
            'location_id' => $this->location->id,
            'prefix' => 'B',
        ]);

        $this->guestTake(['service_id' => $farmasi->id])
            ->assertJsonPath('data.code', 'B001');
    }

    public function test_numbering_restarts_next_day(): void
    {
        $this->guestTake()->assertJsonPath('data.code', 'A001');

        $this->travelTo(Carbon::parse('2026-12-15 10:00:00')); // Selasa

        $this->guestTake()
            ->assertJsonPath('data.code', 'A001')
            ->assertJsonPath('data.queue_date', '2026-12-15');
    }

    public function test_customer_ticket_is_linked_to_account(): void
    {
        $customer = User::factory()->create();
        $this->asUser($customer);

        $this->postJson('/api/locations/klinik-sehat/tickets', [
            'service_id' => $this->service->id,
            'source' => 'app',
        ])
            ->assertCreated()
            ->assertJsonPath('data.source', 'app');

        $this->assertDatabaseHas('tickets', [
            'code' => 'A001',
            'user_id' => $customer->id,
            'guest_id' => null,
        ]);
    }

    public function test_owner_and_staff_cannot_take_ticket(): void
    {
        $this->asUser(User::factory()->owner()->create());

        $this->postJson('/api/locations/klinik-sehat/tickets', ['service_id' => $this->service->id])
            ->assertForbidden()
            ->assertJsonPath('message', 'Hanya pelanggan yang dapat mengambil nomor antrean.');

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_holder_can_only_have_one_active_ticket_per_location(): void
    {
        $guestId = (string) Str::uuid();
        $this->guestTake([], $guestId)->assertCreated();

        $this->guestTake([], $guestId)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Anda masih memiliki antrean aktif di tempat ini.')
            ->assertJsonPath('ticket.code', 'A001');

        $this->guestTake()->assertCreated()->assertJsonPath('data.code', 'A002');
    }

    public function test_daily_quota_is_enforced(): void
    {
        $this->service->update(['daily_quota' => 2]);

        $this->guestTake()->assertCreated();
        $this->guestTake()->assertCreated();

        $this->guestTake()
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kuota antrean layanan ini hari ini sudah habis.');

        $this->assertDatabaseCount('tickets', 2);
    }

    public function test_closed_location_rejects_tickets(): void
    {
        $this->travelTo(Carbon::parse('2026-12-20 10:00:00')); // Minggu

        $this->guestTake()
            ->assertStatus(409)
            ->assertJsonPath('message', 'Tempat ini sedang tutup.');
    }

    public function test_paused_location_rejects_tickets(): void
    {
        $this->location->update(['is_paused' => true, 'pause_reason' => 'Dokter istirahat']);

        $this->guestTake()
            ->assertStatus(409)
            ->assertJsonPath('message', 'Tempat ini sedang menjeda antrean.')
            ->assertJsonPath('pause_reason', 'Dokter istirahat');
    }

    public function test_inactive_or_foreign_service_is_rejected(): void
    {
        $this->service->update(['is_active' => false]);

        $this->guestTake()
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id' => 'Layanan tidak tersedia di tempat ini.']);

        $foreign = Service::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
        ]);

        $this->guestTake(['service_id' => $foreign->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_id']);
    }

    public function test_guest_must_send_device_id_and_name(): void
    {
        $this->postJson('/api/locations/klinik-sehat/tickets', ['service_id' => $this->service->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_id', 'guest_name']);
    }

    public function test_unknown_location_returns_404(): void
    {
        $this->postJson('/api/locations/tidak-ada/tickets', ['service_id' => $this->service->id])
            ->assertNotFound();
    }
}