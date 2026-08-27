<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\TestCase;

class LoginTest extends TestCase
{
    public function test_login_succeeds_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'owner@example.test',
            'password' => 'Password123!',
            'device_id' => 'test-device-1',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => ['token', 'token_type', 'expires_in', 'user'],
                'message',
            ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'owner@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_account_locks_after_five_failed_attempts(): void
    {
        $user = User::query()->where('email', 'owner@example.test')->firstOrFail();
        $user->update(['failed_login_attempts' => 0, 'locked_at' => null]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'owner@example.test',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $user->refresh();
        $this->assertNotNull($user->locked_at);
        $this->assertTrue($user->isLocked());

        $this->postJson('/api/v1/auth/login', [
            'email' => 'owner@example.test',
            'password' => 'Password123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
