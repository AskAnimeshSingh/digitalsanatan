<?php

namespace App\Services;

use App\Jobs\SendMessage;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public const TTL_MINUTES = 10;

    public function send(string $identifier): void
    {
        $key = 'otp:'.$identifier;
        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages(['identifier' => 'Too many OTP requests. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).']);
        }
        RateLimiter::hit($key, 600);

        $code = (string) random_int(100000, 999999);
        OtpCode::where('identifier', $identifier)->delete();
        OtpCode::create(['identifier' => $identifier, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::TTL_MINUTES)]);

        $body = "{$code} is your OTP for ".site_name().'. It is valid for '.self::TTL_MINUTES.' minutes. Do not share it.';
        $channel = str_contains($identifier, '@') ? 'email' : 'sms';

        // Local development without a provider: the code goes to storage/logs only.
        $configured = $channel === 'email' ? (bool) setting('mail.host') : (bool) setting('sms.auth_key');
        if (! $configured) {
            if (app()->environment('local', 'testing')) {
                Log::info("OTP for {$identifier}: {$code}");

                return;
            }
            throw ValidationException::withMessages(['identifier' => strtoupper($channel).' login is not available right now. Please use another method.']);
        }

        SendMessage::dispatchSync($channel, $identifier, 'otp', 'Your OTP', $channel === 'email' ? $body : $code);
    }

    public function verify(string $identifier, string $code): bool
    {
        $otp = OtpCode::where('identifier', $identifier)->where('expires_at', '>', now())->latest('id')->first();
        if (! $otp || $otp->attempts >= 5) {
            return false;
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return false;
        }
        $otp->delete();

        return true;
    }
}
