<?php

namespace App\Services;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class OTPService
{
    const EXPIRY_MINUTES = 5;
    const MAX_ATTEMPTS_PER_HOUR = 3;

    public function send(string $phone): bool
    {
        // Rate limit: max 3 OTPs per phone per hour
        $key = 'otp:' . $phone;
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS_PER_HOUR)) {
            throw new \RuntimeException('Too many OTP requests. Please wait before trying again.');
        }

        RateLimiter::hit($key, 3600);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'phone' => $phone,
            'code' => $code,
            'expires_at' => now()->addMinutes(self::EXPIRY_MINUTES),
        ]);

        return $this->sendSms($phone, $code);
    }

    public function verify(string $phone, string $code): bool
    {
        $otp = OtpCode::where('phone', $phone)
            ->where('code', $code)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->first();

        if (!$otp) {
            return false;
        }

        $otp->update(['verified_at' => now()]);

        return true;
    }

    private function sendSms(string $phone, string $code): bool
    {
        $gatewayUrl = config('services.sms.gateway_url');
        $apiKey = config('services.sms.api_key');

        // In development, log the OTP instead of sending
        if (app()->environment('local')) {
            Log::info("OTP for {$phone}: {$code}");
            return true;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
            ])->post($gatewayUrl, [
                'phone' => $phone,
                'message' => "Your Ashyaa verification code is: {$code}",
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('SMS sending failed', ['phone' => $phone, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
