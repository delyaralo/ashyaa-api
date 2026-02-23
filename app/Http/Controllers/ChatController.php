<?php

namespace App\Http\Controllers;

use App\Events\NewMessage;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Notification;
use App\Services\ImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function __construct(
        private ImageService $imageService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $conversations = Conversation::where('buyer_id', $user->id)
            ->orWhere('seller_id', $user->id)
            ->with([
                'listing:id,title',
                'listing.images' => fn ($q) => $q->where('is_primary', true),
                'buyer:id,name,avatar_url',
                'seller:id,name,avatar_url',
                'latestMessage',
            ])
            ->orderByDesc('last_message_at')
            ->paginate(20);

        return response()->json($conversations);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'listing_id' => 'required|exists:listings,id',
        ]);

        $user = $request->user();
        $listing = Listing::findOrFail($request->listing_id);

        if ($listing->user_id === $user->id) {
            return response()->json(['message' => 'Cannot start conversation with yourself.'], 422);
        }

        $conversation = Conversation::firstOrCreate([
            'listing_id' => $listing->id,
            'buyer_id' => $user->id,
            'seller_id' => $listing->user_id,
        ]);

        $conversation->load(['listing:id,title', 'buyer:id,name,avatar_url', 'seller:id,name,avatar_url']);

        return response()->json(['conversation' => $conversation], 201);
    }

    public function messages(Conversation $conversation, Request $request): JsonResponse
    {
        $user = $request->user();

        if ($conversation->buyer_id !== $user->id && $conversation->seller_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        // Mark messages as read
        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender:id,name,avatar_url')
            ->orderByDesc('created_at')
            ->paginate(50);

        return response()->json($messages);
    }

    public function sendMessage(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();

        if ($conversation->buyer_id !== $user->id && $conversation->seller_id !== $user->id) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        if ($conversation->is_blocked) {
            return response()->json(['message' => 'This conversation is blocked.'], 403);
        }

        $request->validate([
            'body' => 'required_without:image|nullable|string|max:2000',
            'image' => 'required_without:body|nullable|image|max:5120',
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            $result = $this->imageService->upload($request->file('image'), 'chat');
            $imageUrl = $result['image_url'];
        }

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $request->body,
            'image_url' => $imageUrl,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // Notify the other party
        $recipientId = $conversation->buyer_id === $user->id
            ? $conversation->seller_id
            : $conversation->buyer_id;

        Notification::create([
            'user_id' => $recipientId,
            'type' => 'new_message',
            'title' => $user->name,
            'body' => $request->body ?? 'Sent an image',
            'data' => ['conversation_id' => $conversation->id],
        ]);

        broadcast(new NewMessage($message))->toOthers();

        return response()->json(['message' => $message->load('sender:id,name,avatar_url')], 201);
    }
}
