<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'app' => config('app.name'),
                'database' => 'ok',
            ])
            ->assertJsonStructure(['status', 'app', 'database', 'time']);
    }

    public function test_health_time_uses_jakarta_timezone(): void
    {
        $time = $this->getJson('/api/health')->json('time');

        $this->assertStringEndsWith('+07:00', $time);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->get('/api/tidak-ada')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    }
}