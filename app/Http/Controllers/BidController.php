<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Services\BidService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BidController extends Controller
{
    public function __construct(
        private BidService $bidService,
    ) {}

    public function store(Request $request, Listing $listing): JsonResponse
    {
        $request->validate([
            'amount' => 'required|numeric|min:1000',
        ]);

        try {
            $bid = $this->bidService->placeBid($listing, $request->user(), $request->amount);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['bid' => $bid->load('user:id,name')], 201);
    }

    public function index(Listing $listing): JsonResponse
    {
        $bids = $listing->bids()
            ->with('user:id,name,avatar_url')
            ->orderByDesc('amount')
            ->paginate(20);

        return response()->json($bids);
    }
}
