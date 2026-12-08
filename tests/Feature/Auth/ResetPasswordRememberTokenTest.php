<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Mindigo\Auth\Models\User;
use Mindigo\Auth\Services\ForgotPasswordService;
use Tests\TestCase;

class ResetPasswordRememberTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_rotates_remember_token_and_fires_event(): void
    {
        Event::fake([PasswordReset::class]);

        $user = User::factory()->create(['email' => 'student@example.com']);
        $user->forceFill(['remember_token' => 'old-remember-token'])->save();

        Cache::put('otp_verified_'.md5($user->email), true, now()->addMinutes(10));

        $this->assertTrue(app(ForgotPasswordService::class)->resetPassword([
            'email' => $user->email,
            'password' => 'new-secure-password',
        ]));

        $user->refresh();
        $this->assertTrue(Hash::check('new-secure-password', $user->password));
        $this->assertNotSame('old-remember-token', $user->remember_token);
        Event::assertDispatched(PasswordReset::class, fn ($e) => $e->user->is($user));
    }

    public function test_reset_without_verified_otp_changes_nothing(): void
    {
        $user = User::factory()->create(['email' => 'student@example.com']);
        $user->forceFill(['remember_token' => 'old-remember-token'])->save();

        $this->assertFalse(app(ForgotPasswordService::class)->resetPassword([
            'email' => $user->email,
            'password' => 'new-secure-password',
        ]));

        $this->assertSame('old-remember-token', $user->fresh()->remember_token);
    }
}
