<?php

use Illuminate\Support\Facades\Broadcast;

// Private channel for conversations (only participants)
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    $conversation = \App\Models\Conversation::find($conversationId);
    if (!$conversation) {
        return false;
    }
    return $user->id === $conversation->buyer_id || $user->id === $conversation->seller_id;
});

// Private channel for user notifications
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
