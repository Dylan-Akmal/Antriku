<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Senin pukul 12.00, saat klinik sedang buka.
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00'));
    }

    public function test_demo_data_has_history_and_live_queue(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(3, Location::count());
        $this->assertDatabaseHas('users', ['email' => 'owner@antriku.test', 'role' => 'owner']);
        $this->assertDatabaseHas('users', ['email' => 'bima@antriku.test', 'role' => 'staff']);
        $this->assertDatabaseHas('users', ['email' => 'leeah@antriku.test', 'role' => 'customer']);
        $this->assertGreaterThan(1000, Ticket::count());
        $this->assertDatabaseCount('counter_reservations', 1);

        $klinik = Location::where('slug', 'klinik-sehat-bojongsoang')->firstOrFail();

        $this->getJson("/api/locations/{$klinik->slug}/queue")
            ->assertOk()
            ->assertJsonPath('location.is_open', true)
            ->assertJsonPath('services.0.waiting_count', fn (int $count) => $count >= 3);

        Sanctum::actingAs(User::where('email', 'owner@antriku.test')->firstOrFail());

        $this->getJson("/api/owner/locations/{$klinik->id}/report")
            ->assertOk()
            ->assertJsonPath('summary.total', fn (int $total) => $total > 100)
            ->assertJsonPath('summary.rating_count', fn (int $count) => $count > 0);
    }

    public function test_seeder_skips_when_demo_data_exists(): void
    {
        $this->seed(DemoDataSeeder::class);
        $tickets = Ticket::count();

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($tickets, Ticket::count());
        $this->assertSame(3, Location::count());
    }
}