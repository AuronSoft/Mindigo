<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Mindigo\Auth\Models\MindigoIdToken;
use Mindigo\Auth\Models\User;
use Tests\TestCase;

class SuspendedMindigoIdLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function suspendedUser(): User
    {
        return User::factory()->create([
            'email' => 'student@example.com',
            'role' => 'student',
            'is_active' => false,
        ]);
    }

    public function test_no_code_is_sent_to_suspended_account(): void
    {
        Mail::fake();
        $this->suspendedUser();

        $this->postJson(route('Mindigo-id.send'), [
            'email' => 'student@example.com',
            'type' => 'otp',
        ])->assertOk()->assertJson(['ok' => true]);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('Mindigo_id_tokens', 0);
    }

    public function test_suspended_account_cannot_log_in_with_otp(): void
    {
        $this->suspendedUser();

        MindigoIdToken::create([
            'email' => 'student@example.com',
            'token' => str_repeat('a', 64),
            'otp' => '123456',
            'type' => 'otp',
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->postJson(route('Mindigo-id.verify-otp'), [
            'email' => 'student@example.com',
            'otp' => '123456',
        ])->assertStatus(403);

        $this->assertGuest();
    }

    public function test_suspended_account_cannot_log_in_with_magic_link(): void
    {
        $this->suspendedUser();

        MindigoIdToken::create([
            'email' => 'student@example.com',
            'token' => hash('sha256', 'plain-token'),
            'type' => 'magic_link',
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->get(URL::temporarySignedRoute('Mindigo-id.verify', now()->addMinutes(15), ['token' => 'plain-token']))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
