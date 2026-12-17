<?php

namespace Tests\Feature\Owner\Locations;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateLocationHoursTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Tujuh hari 07:30-16:00, dengan penimpaan per hari, mis. [7 => ['is_closed' => true]].
     */
    private function hours(array $overrides = []): array
    {
        $hours = collect(range(1, 7))->map(fn (int $day) => [
            'day_of_week' => $day,
            'is_closed' => false,
            'open_time' => '07:30',
            'close_time' => '16:00',
        ])->all();

        foreach ($overrides as $day => $values) {
            $hours[$day - 1] = array_merge($hours[$day - 1], $values);
        }

        return $hours;
    }

    private function ownLocation(): Location
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);

        return Location::factory()->withDefaultHours()->create(['owner_id' => $owner->id]);
    }

    public function test_owner_can_update_hours(): void
    {
        $location = $this->ownLocation();

        $this->putJson("/api/owner/locations/{$location->id}/hours", [
            'hours' => $this->hours([7 => ['is_closed' => true]]),
        ])
            ->assertOk()
            ->assertJsonPath('data.hours.0.open_time', '07:30')
            ->assertJsonPath('data.hours.0.close_time', '16:00')
            ->assertJsonPath('data.hours.6.is_closed', true);

        $this->assertDatabaseHas('location_hours', [
            'location_id' => $location->id,
            'day_of_week' => 1,
            'open_time' => '07:30:00',
        ]);
        $this->assertDatabaseCount('location_hours', 7);
    }

    public function test_closed_day_clears_its_times(): void
    {
        $location = $this->ownLocation();

        $this->putJson("/api/owner/locations/{$location->id}/hours", [
            'hours' => $this->hours([3 => ['is_closed' => true]]),
        ])
            ->assertOk()
            ->assertJsonPath('data.hours.2.is_closed', true)
            ->assertJsonPath('data.hours.2.open_time', null)
            ->assertJsonPath('data.hours.2.close_time', null);
    }

    public function test_all_seven_days_are_required(): void
    {
        $location = $this->ownLocation();

        $this->putJson("/api/owner/locations/{$location->id}/hours", [
            'hours' => array_slice($this->hours(), 0, 6),
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.hours.0', 'Jam buka harus diisi untuk 7 hari.');
    }

    public function test_close_time_must_be_after_open_time(): void
    {
        $location = $this->ownLocation();

        $this->putJson("/api/owner/locations/{$location->id}/hours", [
            'hours' => $this->hours([1 => ['open_time' => '16:00', 'close_time' => '07:30']]),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'hours.0.close_time' => 'Jam tutup harus lebih besar dari jam buka.',
            ]);
    }
    
    public function test_days_must_not_repeat(): void
    {
        $location = $this->ownLocation();

        $this->putJson("/api/owner/locations/{$location->id}/hours", [
            'hours' => $this->hours([2 => ['day_of_week' => 1]]),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hours.1.day_of_week');
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        $this->putJson("/api/owner/locations/{$other->id}/hours", [
            'hours' => $this->hours(),
        ])->assertNotFound();
    }
}