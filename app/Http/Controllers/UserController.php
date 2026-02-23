<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private ImageService $imageService,
    ) {}

    public function show(User $user): JsonResponse
    {
        $user->load(['city', 'receivedReviews' => fn ($q) => $q->latest()->limit(10)]);
        $user->loadCount(['listings' => fn ($q) => $q->active(), 'receivedReviews']);

        return response()->json(['user' => $user]);
    }

    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:100',
            'city_id' => 'sometimes|exists:cities,id',
            'lang' => 'sometimes|in:ku,ar,en',
            'avatar' => 'sometimes|image|max:2048',
            'fcm_token' => 'sometimes|string|max:255',
        ]);

        $user = $request->user();
        $data = $request->only(['name', 'city_id', 'lang', 'fcm_token']);

        if ($request->hasFile('avatar')) {
            $result = $this->imageService->upload($request->file('avatar'), 'avatars');
            $data['avatar_url'] = $result['image_url'];
        }

        $user->update($data);

        return response()->json(['user' => $user->fresh()]);
    }
}
