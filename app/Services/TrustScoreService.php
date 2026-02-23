<?php

namespace App\Services;

use App\Models\User;

class TrustScoreService
{
    const SUCCESSFUL_SALE = 5;
    const ACCOUNT_AGE_BONUS = 10;       // 3+ months
    const ITEM_MISMATCH_REPORT = -15;
    const AI_SUSPICIOUS_FLAG = -5;
    const CONFIRMED_SCAM = -50;

    const MIN_SCORE = 0;
    const MAX_SCORE = 100;

    public function adjust(User $user, int $points, string $reason = ''): int
    {
        $newScore = max(self::MIN_SCORE, min(self::MAX_SCORE, $user->trust_score + $points));
        $user->update(['trust_score' => $newScore]);

        return $newScore;
    }

    public function onSuccessfulSale(User $user): int
    {
        $user->increment('total_sales');
        return $this->adjust($user, self::SUCCESSFUL_SALE, 'successful_sale');
    }

    public function onItemMismatchReport(User $user): int
    {
        return $this->adjust($user, self::ITEM_MISMATCH_REPORT, 'item_mismatch_report');
    }

    public function onAISuspiciousFlag(User $user): int
    {
        return $this->adjust($user, self::AI_SUSPICIOUS_FLAG, 'ai_suspicious');
    }

    public function onConfirmedScam(User $user): int
    {
        $score = $this->adjust($user, self::CONFIRMED_SCAM, 'confirmed_scam');

        // Auto-suspend/ban based on complaints
        $reportCount = $user->reports()->where('status', 'resolved')->count();
        if ($reportCount >= 5) {
            $user->update(['status' => 'banned']);
        } elseif ($reportCount >= 3) {
            $user->update(['status' => 'suspended']);
        }

        return $score;
    }

    public function applyAccountAgeBonus(User $user): void
    {
        if ($user->created_at->diffInMonths(now()) >= 3 && $user->trust_score < self::MAX_SCORE) {
            $this->adjust($user, self::ACCOUNT_AGE_BONUS, 'account_age_bonus');
        }
    }
}
