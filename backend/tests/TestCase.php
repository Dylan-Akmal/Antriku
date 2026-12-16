<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /**
     * Login cepat untuk tes biasa (tanpa token sungguhan di database).
     */
    protected function asUser(?User $user = null, string $role = User::ROLE_CUSTOMER): User
    {
        $user ??= User::factory()->create(['role' => $role]);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    /**
     * Token sungguhan, dipakai untuk tes yang mencabut atau menghitung token.
     */
    protected function tokenFor(User $user, string $name = 'test'): string
    {
        return $user->createToken($name)->plainTextToken;
    }
}