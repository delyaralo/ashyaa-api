<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'reviewed_user_id' => 'required|exists:users,id',
            'listing_id' => 'required|exists:listings,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
        ]);

        $user = $request->user();

        if ($user->id === (int) $request->reviewed_user_id) {
            return response()->json(['message' => 'Cannot review yourself.'], 422);
        }

        // Check if already reviewed
        $exists = Review::where('reviewer_id', $user->id)
            ->where('listing_id', $request->listing_id)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'You already reviewed this transaction.'], 422);
        }

        $review = Review::create([
            'reviewer_id' => $user->id,
            'reviewed_user_id' => $request->reviewed_user_id,
            'listing_id' => $request->listing_id,
            'rating' => $request->rating,
            'comment' => $request->comment,
        ]);

        Notification::create([
            'user_id' => $request->reviewed_user_id,
            'type' => 'review',
            'title' => 'هەڵسەنگاندنی نوێ',
            'body' => "{$user->name} هەڵسەنگاندنی {$request->rating} ئەستێرەی پێ دایت.",
            'data' => ['review_id' => $review->id, 'listing_id' => $request->listing_id],
        ]);

        return response()->json(['review' => $review], 201);
    }
}
