<?php

namespace App\Actions;

use App\Models\Conversation;
use App\Models\User;

class AssignConversation
{
    public function handle(Conversation $conversation, ?User $assignee): Conversation
    {
        $conversation->forceFill(['assignee_id' => $assignee?->id])->save();

        return $conversation->refresh();
    }
}
