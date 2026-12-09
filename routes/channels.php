<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('inbox', fn (User $user) => $user->is_active);

Broadcast::channel('conversation.{conversationId}', function (User $user, int $conversationId) {
    return $user->is_active && Conversation::query()->whereKey($conversationId)->exists();
});
