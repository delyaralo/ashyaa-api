<?php

namespace App\Http\Controllers;

use App\Events\ListingSold;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Notification;
use App\Services\ImageService;
use App\Services\TrustScoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ListingController extends Controller
{
    public function __construct(
        private ImageService $imageService,
        private TrustScoreService $trustScoreService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Listing::with(['images', 'city', 'category', 'user:id,name,avatar_url,trust_score'])
            ->active();

        if ($request->filled('category_id')) {
            $query->byCategory($request->category_id);
        }
        if ($request->filled('city_id')) {
            $query->byCity($request->city_id);
        }
        if ($request->filled('sell_type')) {
            $query->where('sell_type', $request->sell_type);
        }
        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }
        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }
        if ($request->filled('q')) {
            $query->search($request->q);
        }
        if ($request->boolean('featured')) {
            $query->featured();
        }
        if ($request->boolean('ending_soon')) {
            $query->endingSoon();
        }

        $sortField = $request->input('sort', 'created_at');
        $sortDir = $request->input('dir', 'desc');
        $allowedSorts = ['created_at', 'price', 'view_count', 'bid_end_at'];
        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortDir === 'asc' ? 'asc' : 'desc');
        }

        $listings = $query->paginate($request->input('per_page', 20));

        return response()->json($listings);
    }

    public function show(Listing $listing): JsonResponse
    {
        if ($listing->status !== 'active') {
            if (!auth('sanctum')->check() || auth('sanctum')->id() !== $listing->user_id) {
                abort(404);
            }
        }

        $listing->increment('view_count');
        $listing->load([
            'images',
            'videos',
            'city',
            'category',
            'user:id,name,avatar_url,trust_score,total_sales,created_at,city_id',
            'user.city',
            'bids' => fn ($q) => $q->with('user:id,name')->limit(10),
        ]);

        return response()->json(['listing' => $listing]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'category_id' => 'required|exists:categories,id',
            'sell_type' => 'required|in:direct_buy,bid,both',
            'price' => 'required_if:sell_type,direct_buy,both|nullable|numeric|min:1000',
            'price_usd' => 'nullable|numeric|min:1',
            'bid_start_price' => 'required_if:sell_type,bid,both|nullable|numeric|min:1000',
            'bid_duration_hours' => 'required_if:sell_type,bid,both|nullable|in:24,48,72',
            'is_negotiable' => 'boolean',
            'condition' => 'required|in:new,like_new,good,fair,poor',
            'weight' => 'nullable|numeric|min:0.01|max:99999',
            'length' => 'nullable|numeric|min:0.1|max:99999',
            'city_id' => 'required|exists:cities,id',
            'neighborhood' => 'nullable|string|max:100',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'ai_analysis' => 'nullable|array',
            'ai_estimated_price' => 'nullable|numeric',
            'images' => 'required|array|min:1|max:10',
            'images.*' => 'image|max:5120',
        ]);

        $user = $request->user();

        $listing = Listing::create([
            'user_id' => $user->id,
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'ai_analysis' => $request->ai_analysis,
            'sell_type' => $request->sell_type,
            'price' => $request->price,
            'price_usd' => $request->price_usd,
            'ai_estimated_price' => $request->ai_estimated_price,
            'bid_start_price' => $request->bid_start_price,
            'bid_duration_hours' => $request->bid_duration_hours,
            'bid_end_at' => $request->bid_duration_hours
                ? now()->addHours($request->bid_duration_hours)
                : null,
            'current_bid' => $request->bid_start_price,
            'is_negotiable' => $request->boolean('is_negotiable'),
            'condition' => $request->condition,
            'weight' => $request->weight,
            'length' => $request->length,
            'city_id' => $request->city_id,
            'neighborhood' => $request->neighborhood,
            'lat' => $request->lat,
            'lng' => $request->lng,
            'status' => 'pending_review',
        ]);

        // Upload images
        foreach ($request->file('images') as $index => $image) {
            $result = $this->imageService->upload($image);
            $listing->images()->create([
                'image_url' => $result['image_url'],
                'thumbnail_url' => $result['thumbnail_url'],
                'sort_order' => $index,
                'is_primary' => $index === 0,
            ]);
        }

        $listing->load(['images', 'city', 'category']);

        return response()->json(['listing' => $listing, 'message' => 'Listing submitted for review.'], 201);
    }

    public function update(Request $request, Listing $listing): JsonResponse
    {
        if ($listing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'title' => 'sometimes|string|max:200',
            'description' => 'sometimes|string|max:5000',
            'price' => 'sometimes|nullable|numeric|min:1000',
            'is_negotiable' => 'sometimes|boolean',
            'neighborhood' => 'sometimes|nullable|string|max:100',
            'weight' => 'nullable|numeric',
            'length' => 'nullable|numeric',
        ]);

        $listing->update($request->only([
            'title', 'description', 'price', 'is_negotiable', 'neighborhood', 'weight', 'length',
        ]));

        return response()->json(['listing' => $listing->fresh()]);
    }

    public function destroy(Request $request, Listing $listing): JsonResponse
    {
        if ($listing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $listing->update(['status' => 'removed']);

        return response()->json(['message' => 'Listing removed.']);
    }

    public function markSold(Request $request, Listing $listing): JsonResponse
    {
        if ($listing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $request->validate([
            'sold_to_user_id' => 'nullable|exists:users,id',
        ]);

        $listing->update([
            'status' => 'sold',
            'sold_to_user_id' => $request->sold_to_user_id,
            'sold_at' => now(),
        ]);

        $this->trustScoreService->onSuccessfulSale($request->user());

        broadcast(new ListingSold($listing->fresh()));

        return response()->json(['listing' => $listing->fresh()]);
    }

    public function myListings(Request $request): JsonResponse
    {
        $query = $request->user()->listings()
            ->with(['images', 'city', 'category']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $listings = $query->latest()->paginate(20);

        return response()->json($listings);
    }

    public function confirmHandover(Request $request, Listing $listing): JsonResponse
    {
        if ($listing->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        // Notify the buyer
        if ($listing->sold_to_user_id) {
            Notification::create([
                'user_id' => $listing->sold_to_user_id,
                'type' => 'handover_confirmed',
                'title' => 'فرۆشیار پشتڕاستی کردەوە',
                'body' => "فرۆشیار پشتڕاستی دەستگیرکردنی {$listing->title} کردەوە. تکایە پشتڕاست بکەرەوە کە وەرتگرتووە.",
                'data' => ['listing_id' => $listing->id],
            ]);
        }

        return response()->json(['message' => 'Handover confirmed. Waiting for buyer confirmation.']);
    }

    public function confirmReceived(Request $request, Listing $listing): JsonResponse
    {
        if ($listing->sold_to_user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $this->trustScoreService->onSuccessfulSale($listing->user);

        Notification::create([
            'user_id' => $listing->user_id,
            'type' => 'item_received',
            'title' => 'کڕیار وەریگرت!',
            'body' => "کڕیار پشتڕاستی کردەوە کە {$listing->title} وەریگرتووە.",
            'data' => ['listing_id' => $listing->id],
        ]);

        return response()->json(['message' => 'Receipt confirmed. Thank you!']);
    }

    public function openDispute(Request $request, Listing $listing): JsonResponse
    {
        $request->validate([
            'reason' => 'required|in:scam,fake_photos,item_mismatch,other',
            'description' => 'required|string|max:1000',
            'evidence' => 'nullable|image|max:5120',
        ]);

        $evidenceUrl = null;
        if ($request->hasFile('evidence')) {
            $result = $this->imageService->upload($request->file('evidence'), 'disputes');
            $evidenceUrl = $result['image_url'];
        }

        $listing->reports()->create([
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $listing->user_id,
            'reason' => $request->reason,
            'description' => $request->description,
            'evidence_url' => $evidenceUrl,
        ]);

        return response()->json(['message' => 'Dispute opened. Admin will review shortly.']);
    }
}
