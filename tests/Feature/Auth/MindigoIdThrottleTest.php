<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MindigoIdThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_endpoint_uses_named_limiter_and_accepts_first_request(): void
    {
        Mail::fake();

        $this->postJson(route('Mindigo-id.send'), [
            'email' => 'nobody@example.com',
            'type' => 'otp',
        ])->assertOk()->assertJson(['ok' => true]);
    }

    public function test_send_endpoint_is_limited_after_five_requests(): void
    {
        Mail::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('Mindigo-id.send'), [
                'email' => 'nobody@example.com',
                'type' => 'otp',
            ])->assertOk();
        }

        $this->postJson(route('Mindigo-id.send'), [
            'email' => 'nobody@example.com',
            'type' => 'otp',
        ])->assertStatus(429);
    }

}
