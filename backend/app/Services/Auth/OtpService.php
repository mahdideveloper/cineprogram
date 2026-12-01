<?php

namespace App\Services\Auth;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\Sms\SmsGateway;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(private SmsGateway $sms) {}

    public function request(string $phone): void
    {
        $phone = User::normalizePhone($phone);
        $key = 'otp:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['phone' => 'تعداد درخواست زیاد است. کمی بعد دوباره تلاش کنید.']);
        }
        RateLimiter::hit($key, 120);

        $length = config('cineprogram.otp.length');
        $code = (string) random_int(10 ** ($length - 1), 10 ** $length - 1);

        OtpCode::where('phone', $phone)->whereNull('used_at')->delete();
        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(config('cineprogram.otp.ttl_minutes')),
        ]);

        $this->sms->sendOtp($phone, $code);
    }

    /** Verifies the code and returns the user, creating it on first login. */
    public function verify(string $phone, string $code, ?string $name = null): User
    {
        $phone = User::normalizePhone($phone);
        $otp = OtpCode::where('phone', $phone)->whereNull('used_at')->latest('id')->first();

        $invalid = fn () => ValidationException::withMessages(['code' => 'کد واردشده درست نیست یا منقضی شده است.']);

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= config('cineprogram.otp.max_attempts')) {
            throw $invalid();
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            throw $invalid();
        }

        $otp->update(['used_at' => now()]);

        $user = User::firstOrCreate(['phone' => $phone], ['name' => $name ?: 'کاربر جدید']);
        if (! $user->phone_verified_at) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        return $user;
    }
}
