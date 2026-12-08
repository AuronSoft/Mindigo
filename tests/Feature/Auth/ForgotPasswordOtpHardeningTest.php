<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Cache;
use Mindigo\Auth\Services\ForgotPasswordService;
use Tests\TestCase;

class ForgotPasswordOtpHardeningTest extends TestCase
{
    private const EMAIL = 'student@example.com';

    private function service(): ForgotPasswordService
    {
        return app(ForgotPasswordService::class);
    }

    private function seedOtp(string $otp = '123456'): void
    {
        Cache::put('otp_'.md5(self::EMAIL), $otp, now()->addMinutes(10));
    }

    public function test_correct_otp_is_accepted_only_once(): void
    {
        $this->seedOtp();

        $this->assertTrue($this->service()->verifyOtp(['email' => self::EMAIL, 'otp' => '123456']));
        $this->assertFalse($this->service()->verifyOtp(['email' => self::EMAIL, 'otp' => '123456']));
    }

    public function test_otp_is_invalidated_after_five_wrong_attempts(): void
    {
        $this->seedOtp();

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($this->service()->verifyOtp(['email' => self::EMAIL, 'otp' => '000000']));
        }

        $this->assertFalse($this->service()->verifyOtp(['email' => self::EMAIL, 'otp' => '123456']));
    }

    public function test_wrong_attempts_below_limit_keep_otp_usable(): void
    {
        $this->seedOtp();

        for ($i = 0; $i < 4; $i++) {
            $this->service()->verifyOtp(['email' => self::EMAIL, 'otp' => '000000']);
        }

        $this->assertTrue($this->service()->verifyOtp(['email' => self::EMAIL, 'otp' => '123456']));
    }
}
