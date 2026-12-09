<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $user->is_active;
    }

    public function update(User $user, Conversation $conversation): bool
    {
        return $user->is_active;
    }

    public function assign(User $user, Conversation $conversation): bool
    {
        return $user->is_active;
    }
}
