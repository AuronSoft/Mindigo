<?php

namespace Mindigo\Auth\Services;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Mindigo\Auth\Mail\MindigoIdOtpMail;
use Mindigo\Auth\Models\User;

class ForgotPasswordService
{
    private const MAX_ATTEMPTS = 5;

    public function sendOtp(array $data): void
    {
        $user = User::where('email', $data['email'])->first();

        // Trả về giống hệt nhau dù email có tồn tại hay không, để không lộ tài khoản.
        if (! $user || ! $user->is_active) {
            return;
        }

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $key = 'otp_'.md5($data['email']);

        Cache::put($key, $otp, now()->addMinutes(10));
        Cache::forget($this->attemptsKey($data['email']));

        Mail::to($data['email'])->send(
            new MindigoIdOtpMail($otp, $data['email'], 'forgot_password')
        );
    }

    public function verifyOtp(array $data): bool
    {
        $key = 'otp_'.md5($data['email']);
        $cachedOtp = Cache::get($key);

        if (! is_string($cachedOtp) || ! hash_equals($cachedOtp, (string) $data['otp'])) {
            $this->registerFailedAttempt($data['email'], $key);

            return false;
        }

        // OTP chỉ dùng được một lần.
        Cache::forget($key);
        Cache::forget($this->attemptsKey($data['email']));

        Cache::put(
            'otp_verified_'.md5($data['email']),
            true,
            now()->addMinutes(10)
        );

        return true;
    }

    public function resetPassword(array $data): bool
    {
        $verifiedKey = 'otp_verified_'.md5($data['email']);

        if (! Cache::get($verifiedKey)) {
            return false;
        }

        $employee = User::where('email', $data['email'])->firstOrFail();
        $employee->forceFill([
            'password' => Hash::make($data['password']),
            // Vô hiệu hoá cookie "ghi nhớ đăng nhập" trên các thiết bị khác.
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($employee));

        Cache::forget('otp_'.md5($data['email']));
        Cache::forget($verifiedKey);

        return true;
    }

    private function registerFailedAttempt(string $email, string $otpKey): void
    {
        $attemptsKey = $this->attemptsKey($email);
        Cache::add($attemptsKey, 0, now()->addMinutes(10));

        if (Cache::increment($attemptsKey) >= self::MAX_ATTEMPTS) {
            // Quá số lần sai: huỷ OTP, người dùng phải yêu cầu mã mới.
            Cache::forget($otpKey);
            Cache::forget($attemptsKey);
        }
    }

    private function attemptsKey(string $email): string
    {
        return 'otp_attempts_'.md5($email);
    }
}
