<?php

namespace App\Events;

use App\Models\Listing;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BidEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Listing $listing,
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
            'listing_id' => $this->listing->id,
            'winner_id' => $this->listing->current_bidder_id,
            'final_price' => $this->listing->current_bid,
            'status' => $this->listing->status,
        ];
    }
}
