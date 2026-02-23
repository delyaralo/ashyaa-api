<?php

namespace App\Events;

use App\Models\Bid;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NewBid implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Listing $listing,
        public Bid $bid,
        public User $bidder,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('listing.' . $this->listing->id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'bid_id' => $this->bid->id,
            'amount' => $this->bid->amount,
            'bidder_name' => $this->bidder->name,
            'bid_count' => $this->listing->bid_count,
            'bid_end_at' => $this->listing->bid_end_at?->toIso8601String(),
        ];
    }
}
