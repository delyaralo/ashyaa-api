<?php

namespace App\Console\Commands;

use App\Events\BidEnded;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Notification;
use Illuminate\Console\Command;

class EndExpiredBids extends Command
{
    protected $signature = 'bids:end-expired';
    protected $description = 'End expired bid listings and notify winners';

    public function handle(): void
    {
        $listings = Listing::where('status', 'active')
            ->whereIn('sell_type', ['bid', 'both'])
            ->whereNotNull('bid_end_at')
            ->where('bid_end_at', '<=', now())
            ->get();

        foreach ($listings as $listing) {
            if ($listing->current_bidder_id) {
                // We have a winner
                $listing->update([
                    'status' => 'sold',
                    'sold_to_user_id' => $listing->current_bidder_id,
                    'sold_at' => now(),
                ]);

                // Mark winning bid
                $listing->bids()
                    ->where('user_id', $listing->current_bidder_id)
                    ->orderByDesc('amount')
                    ->first()
                    ?->update(['is_winning' => true]);

                // Notify winner
                Notification::create([
                    'user_id' => $listing->current_bidder_id,
                    'type' => 'bid_won',
                    'title' => 'تۆ بردیت! 🎉',
                    'body' => "تۆ مزایەدەکەت بردووە بۆ {$listing->title} بە نرخی " . number_format($listing->current_bid) . " IQD",
                    'data' => ['listing_id' => $listing->id],
                ]);

                // Notify seller
                Notification::create([
                    'user_id' => $listing->user_id,
                    'type' => 'bid_ended',
                    'title' => 'مزایەدە تەواو بوو',
                    'body' => "{$listing->title} فرۆشرا بە " . number_format($listing->current_bid) . " IQD",
                    'data' => ['listing_id' => $listing->id],
                ]);

                // Open chat between winner and seller
                Conversation::firstOrCreate([
                    'listing_id' => $listing->id,
                    'buyer_id' => $listing->current_bidder_id,
                    'seller_id' => $listing->user_id,
                ]);
            } else {
                // No bids — mark as expired
                $listing->update(['status' => 'expired']);

                Notification::create([
                    'user_id' => $listing->user_id,
                    'type' => 'bid_expired',
                    'title' => 'مزایەدە تەواو بوو',
                    'body' => "هیچ مزایەدەیەک نەکرا بۆ {$listing->title}",
                    'data' => ['listing_id' => $listing->id],
                ]);
            }

            broadcast(new BidEnded($listing->fresh()));
        }

        if ($listings->count() > 0) {
            $this->info("Processed {$listings->count()} expired bid(s).");
        }
    }
}
