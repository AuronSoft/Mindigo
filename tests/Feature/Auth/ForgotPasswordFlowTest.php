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

    public function test_unknown_email_gets_the_same_response_without_mail(): void
    {
        Mail::fake();
        $known = User::factory()->create(['email' => 'student@example.com']);

        $knownResponse = $this->postJson(route('password.send-otp'), ['email' => $known->email])->assertOk();
        Mail::assertSentCount(1);

        $this->postJson(route('password.send-otp'), ['email' => 'missing@example.com'])
            ->assertOk()
            ->assertExactJson($knownResponse->json());

        Mail::assertSentCount(1);
        $this->assertNull(Cache::get('otp_'.md5('missing@example.com')));
    }

    public function test_suspended_account_does_not_receive_otp(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'student@example.com', 'is_active' => false]);

        $this->postJson(route('password.send-otp'), ['email' => 'student@example.com'])->assertOk();

        Mail::assertNothingSent();
    }

    public function test_reset_for_unknown_email_looks_like_expired_session(): void
    {
        $this->postJson(route('password.reset'), [
            'email' => 'missing@example.com',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertStatus(422)
            ->assertJsonMissingValidationErrors('email');
    }
}
