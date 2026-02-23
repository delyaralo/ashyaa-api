<?php

namespace App\Services;

use App\Events\NewBid;
use App\Models\Bid;
use App\Models\Listing;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BidService
{
    const MIN_INCREMENT = 5000; // 5,000 IQD
    const ANTI_SNIPE_MINUTES = 5;

    public function placeBid(Listing $listing, User $user, float $amount): Bid
    {
        if (!in_array($listing->sell_type, ['bid', 'both'])) {
            throw new \InvalidArgumentException('This listing does not accept bids.');
        }

        if ($listing->status !== 'active') {
            throw new \InvalidArgumentException('This listing is not active.');
        }

        if ($listing->bid_end_at && $listing->bid_end_at->isPast()) {
            throw new \InvalidArgumentException('Bidding has ended for this listing.');
        }

        if ($listing->user_id === $user->id) {
            throw new \InvalidArgumentException('You cannot bid on your own listing.');
        }

        $minimumBid = $listing->current_bid
            ? $listing->current_bid + self::MIN_INCREMENT
            : ($listing->bid_start_price ?? self::MIN_INCREMENT);

        if ($amount < $minimumBid) {
            throw new \InvalidArgumentException(
                "Minimum bid is " . number_format($minimumBid) . " IQD."
            );
        }

        return DB::transaction(function () use ($listing, $user, $amount) {
            $previousBidderId = $listing->current_bidder_id;

            // Create bid record
            $bid = Bid::create([
                'listing_id' => $listing->id,
                'user_id' => $user->id,
                'amount' => $amount,
                'is_winning' => true,
            ]);

            // Mark previous winning bid as not winning
            Bid::where('listing_id', $listing->id)
                ->where('id', '!=', $bid->id)
                ->where('is_winning', true)
                ->update(['is_winning' => false]);

            // Update listing
            $listing->update([
                'current_bid' => $amount,
                'current_bidder_id' => $user->id,
                'bid_count' => $listing->bid_count + 1,
            ]);

            // Anti-sniping: extend timer if bid in last 5 minutes
            if ($listing->bid_end_at && $listing->bid_end_at->diffInMinutes(now()) < self::ANTI_SNIPE_MINUTES) {
                $listing->update([
                    'bid_end_at' => $listing->bid_end_at->addMinutes(self::ANTI_SNIPE_MINUTES),
                ]);
            }

            // Notify previous bidder they've been outbid
            if ($previousBidderId && $previousBidderId !== $user->id) {
                Notification::create([
                    'user_id' => $previousBidderId,
                    'type' => 'outbid',
                    'title' => 'تۆ پێشخرایت!',
                    'body' => "کەسێک نرخی زیاتری دانا لەسەر {$listing->title}",
                    'data' => ['listing_id' => $listing->id, 'amount' => $amount],
                ]);
            }

            // Notify seller of new bid
            Notification::create([
                'user_id' => $listing->user_id,
                'type' => 'new_bid',
                'title' => 'مزایەدەی نوێ!',
                'body' => number_format($amount) . " IQD لەسەر {$listing->title}",
                'data' => ['listing_id' => $listing->id, 'amount' => $amount, 'bidder_id' => $user->id],
            ]);

            // Broadcast real-time event
            broadcast(new NewBid($listing->fresh(), $bid, $user))->toOthers();

            return $bid;
        });
    }
}
