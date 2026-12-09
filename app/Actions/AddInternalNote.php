<?php

namespace App\Actions;

use App\Enums\MessageAuthor;
use App\Enums\MessageDirection;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class AddInternalNote
{
    public function handle(Conversation $conversation, User $agent, string $body): Message
    {
        return $conversation->messages()->create([
            'direction' => MessageDirection::Note,
            'author_type' => MessageAuthor::Agent,
            'user_id' => $agent->id,
            'body' => $body,
            'channel' => $conversation->channel->value,
            'sent_at' => now(),
        ]);
    }
}
