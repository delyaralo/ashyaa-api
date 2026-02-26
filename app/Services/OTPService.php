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

        return $this->sendWhatsAppOtp($phone, $code);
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

    private function sendWhatsAppOtp(string $phone, string $code): bool
    {
        $gatewayUrl = config('services.sms.gateway_url');
        $apiKey = config('services.sms.api_key');
        $senderId = config('services.sms.sender_id');

        // In development, log the OTP instead of sending
        if (app()->environment('local')) {
            Log::info("OTP for {$phone}: {$code}");
            return true;
        }

        $message = "کۆدی پشتڕاستکردنەوەی ئەشیاء: {$code}\nYour Ashyaa verification code is: {$code}";

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($gatewayUrl, [
                'recipient' => $phone,
                'sender_id' => $senderId,
                'type' => 'plain',
                'message' => $message,
            ]);

            if ($response->successful()) {
                Log::info('WhatsApp OTP sent successfully', ['phone' => $phone]);
                return true;
            }

            Log::error('WhatsApp OTP sending failed', [
                'phone' => $phone,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return false;
        } catch (\Exception $e) {
            Log::error('WhatsApp OTP sending failed', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
