<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mindigo\Auth\Models\User;
use Tests\TestCase;

class SuspendedPasswordLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_user_cannot_log_in_with_password(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'password' => 'secure-password',
            'is_active' => false,
        ]);

        $this->postJson(route('login.store'), [
            'email' => $user->email,
            'password' => 'secure-password',
        ])->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_active_user_still_logs_in(): void
    {
        $user = User::factory()->create([
            'role' => 'student',
            'password' => 'secure-password',
        ]);

        $this->postJson(route('login.store'), [
            'email' => $user->email,
            'password' => 'secure-password',
        ])->assertOk();

        $this->assertAuthenticatedAs($user);
    }
}
