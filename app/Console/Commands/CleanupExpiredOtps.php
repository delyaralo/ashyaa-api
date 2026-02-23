<?php

namespace App\Console\Commands;

use App\Models\OtpCode;
use Illuminate\Console\Command;

class CleanupExpiredOtps extends Command
{
    protected $signature = 'otp:cleanup';
    protected $description = 'Delete expired OTP codes';

    public function handle(): void
    {
        $deleted = OtpCode::where('expires_at', '<', now()->subHour())->delete();

        if ($deleted > 0) {
            $this->info("Deleted {$deleted} expired OTP code(s).");
        }
    }
}
