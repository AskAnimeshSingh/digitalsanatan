<?php

namespace App\Services;

use App\Jobs\SendMessage;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

class OtpService
{
    public const TTL_MINUTES = 10;

    public function send(string $identifier): void
    {
        $this->limit('otp:'.$identifier, 3, 600);
        // One visitor cannot run up the message bill by trying many numbers.
        $this->limit('otp-ip:'.request()->ip(), 15, 3600);

        $code = (string) random_int(100000, 999999);
        OtpCode::where('identifier', $identifier)->delete();
        OtpCode::create(['identifier' => $identifier, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::TTL_MINUTES)]);

        $channels = $this->channels($identifier);
        // Local development without a provider: the code goes to storage/logs only.
        if ($channels === [] && app()->environment('local', 'testing')) {
            Log::info("OTP for {$identifier}: {$code}");

            return;
        }

        $email = "{$code} is your OTP for ".site_name().'. It is valid for '.self::TTL_MINUTES.' minutes. Do not share it.';
        foreach ($channels as $channel) {
            try {
                SendMessage::dispatchSync($channel, $identifier, 'otp', 'Your OTP', $channel === 'email' ? $email : $code);

                return;
            } catch (Throwable $e) {
                report($e); // try the next channel
            }
        }

        throw ValidationException::withMessages(['identifier' => 'We could not send the OTP right now. Please try password login or try again later.']);
    }

    /** Configured delivery channels, best first. Mobile numbers get WhatsApp, then SMS. */
    public function channels(string $identifier): array
    {
        if (str_contains($identifier, '@')) {
            return setting('mail.host') ? ['email'] : [];
        }

        return array_keys(array_filter([
            'whatsapp' => setting('whatsapp.token') && setting('whatsapp.phone_id') && setting('whatsapp.otp_template'),
            'sms' => setting('sms.auth_key') && setting('sms.otp_template_id'),
        ]));
    }

    private function limit(string $key, int $max, int $seconds): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages(['identifier' => 'Too many OTP requests. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minute(s).']);
        }
        RateLimiter::hit($key, $seconds);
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
