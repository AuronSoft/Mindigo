<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Mindigo\Auth\Models\User;
use Tests\TestCase;

class ForgotPasswordFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_reset_password_with_otp(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'student@example.com']);

        $this->postJson(route('password.send-otp'), ['email' => $user->email])->assertOk();

        $otp = Cache::get('otp_'.md5($user->email));
        $this->assertNotNull($otp);

        $this->postJson(route('password.verify-otp'), [
            'email' => $user->email,
            'otp' => $otp,
        ])->assertOk();

        $this->postJson(route('password.reset'), [
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_unknown_email_is_rejected_with_validation_error(): void
    {
        Mail::fake();

        $this->postJson(route('password.send-otp'), ['email' => 'missing@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        Mail::assertNothingSent();
    }
}
