<?php

namespace App\Events;

use App\Models\Listing;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ListingSold implements ShouldBroadcast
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
            'sold_to_user_id' => $this->listing->sold_to_user_id,
            'price' => $this->listing->price,
            'status' => 'sold',
        ];
    }
}
