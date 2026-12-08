<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Mindigo\Auth\Models\MindigoIdToken;
use Mindigo\Auth\Models\User;
use Mindigo\Auth\Services\MindigoIdService;
use Tests\TestCase;

class MindigoIdOtpLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_tokens_can_be_stored_and_verified(): void
    {
        MindigoIdToken::create([
            'email' => 'student@example.com',
            'token' => str_repeat('a', 64),
            'otp' => '123456',
            'type' => 'otp',
            'expires_at' => now()->addMinutes(15),
        ]);

        $record = app(MindigoIdService::class)->verifyOtpToken('student@example.com', '123456');

        $this->assertNotNull($record);
        $this->assertNotNull($record->created_at);
    }

    public function test_user_can_log_in_with_valid_otp(): void
    {
        $user = User::factory()->create(['email' => 'student@example.com', 'role' => 'student']);

        MindigoIdToken::create([
            'email' => 'student@example.com',
            'token' => str_repeat('b', 64),
            'otp' => '654321',
            'type' => 'otp',
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class)
            ->postJson(route('Mindigo-id.verify-otp'), [
                'email' => 'student@example.com',
                'otp' => '654321',
            ])->assertOk()->assertJson(['ok' => true]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_otp_is_rejected(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class)
            ->postJson(route('Mindigo-id.verify-otp'), [
                'email' => 'student@example.com',
                'otp' => '000000',
            ])->assertStatus(422);

        $this->assertGuest();
    }
}
