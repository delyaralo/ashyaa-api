<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(Request $request, Listing $listing): JsonResponse
    {
        $user = $request->user();

        $favorite = Favorite::where('user_id', $user->id)
            ->where('listing_id', $listing->id)
            ->first();

        if ($favorite) {
            $favorite->delete();
            return response()->json(['favorited' => false]);
        }

        Favorite::create([
            'user_id' => $user->id,
            'listing_id' => $listing->id,
        ]);

        return response()->json(['favorited' => true]);
    }

    public function index(Request $request): JsonResponse
    {
        $favorites = $request->user()->favorites()
            ->with(['listing' => fn ($q) => $q->with(['images', 'city', 'category'])])
            ->latest()
            ->paginate(20);

        return response()->json($favorites);
    }
}
