<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class ForgotPasswordRateLimitTest extends TestCase
{
    public function test_verify_otp_is_limited_after_five_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('password.verify-otp'), [
                'email' => 'student@example.com',
                'otp' => '000000',
            ])->assertStatus(422);
        }

        $this->postJson(route('password.verify-otp'), [
            'email' => 'student@example.com',
            'otp' => '000000',
        ])->assertStatus(429);
    }

    public function test_limit_is_tracked_per_email(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('password.verify-otp'), [
                'email' => 'first@example.com',
                'otp' => '000000',
            ]);
        }

        $this->postJson(route('password.verify-otp'), [
            'email' => 'second@example.com',
            'otp' => '000000',
        ])->assertStatus(422);
    }
}
