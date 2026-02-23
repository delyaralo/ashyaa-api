<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TrustScoreService;
use Illuminate\Console\Command;

class UpdateTrustScores extends Command
{
    protected $signature = 'trust:update';
    protected $description = 'Apply daily trust score bonuses (e.g. account age)';

    public function handle(TrustScoreService $trustScoreService): void
    {
        $users = User::where('status', 'active')
            ->where('trust_score', '<', 100)
            ->where('created_at', '<=', now()->subMonths(3))
            ->get();

        $updated = 0;
        foreach ($users as $user) {
            $trustScoreService->applyAccountAgeBonus($user);
            $updated++;
        }

        $this->info("Updated trust scores for {$updated} user(s).");
    }
}
