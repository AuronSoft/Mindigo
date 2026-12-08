<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mindigo\Auth\Models\User;
use Tests\TestCase;

class SuspendedSessionLogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logged_in_user_is_logged_out_once_suspended(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)
            ->get('/student')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_active_user_keeps_access(): void
    {
        $user = User::factory()->create(['role' => 'student']);

        $this->actingAs($user)->get('/student')->assertOk();

        $this->assertAuthenticatedAs($user);
    }
}
