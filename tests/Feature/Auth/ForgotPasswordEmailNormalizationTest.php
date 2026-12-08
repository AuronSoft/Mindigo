<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Mindigo\Auth\Models\User;
use Tests\TestCase;

class ForgotPasswordEmailNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_case_and_spaces_do_not_break_the_flow(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'student@example.com']);

        $this->postJson(route('password.send-otp'), ['email' => '  Student@Example.COM '])->assertOk();

        $otp = Cache::get('otp_'.md5('student@example.com'));
        $this->assertNotNull($otp);

        $this->postJson(route('password.verify-otp'), [
            'email' => 'STUDENT@example.com',
            'otp' => $otp,
        ])->assertOk();

        $this->postJson(route('password.reset'), [
            'email' => 'student@EXAMPLE.com',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
    }

    public function test_mindigo_id_send_accepts_mixed_case_email(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'student@example.com']);

        $this->postJson(route('Mindigo-id.send'), [
            'email' => ' Student@Example.com',
            'type' => 'otp',
        ])->assertOk();

        $this->assertDatabaseHas('Mindigo_id_tokens', ['email' => 'student@example.com', 'type' => 'otp']);
    }
}
