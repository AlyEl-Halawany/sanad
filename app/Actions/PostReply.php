<?php

namespace App\Actions;

use App\Enums\ConversationStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageDirection;
use App\Events\MessageReceived;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PostReply
{
    /**
     * @param  list<array{filename:string, mime_type:?string, byte_size:int}>  $attachments
     */
    public function handle(Conversation $conversation, User $agent, string $body, array $attachments = []): Message
    {
        $message = DB::transaction(function () use ($conversation, $agent, $body, $attachments) {
            $message = $conversation->messages()->create([
                'direction' => MessageDirection::Outbound,
                'author_type' => MessageAuthor::Agent,
                'user_id' => $agent->id,
                'body' => $body,
                'channel' => $conversation->channel->value,
                'attachments' => $attachments === [] ? null : $attachments,
                'sent_at' => now(),
            ]);

            $conversation->forceFill([
                'first_response_at' => $conversation->first_response_at ?? now(),
                'last_message_at' => now(),
                'status' => ConversationStatus::Pending,
                'assignee_id' => $conversation->assignee_id ?? $agent->id,
            ])->save();

            return $message;
        });

        MessageReceived::dispatch($conversation->refresh(), $message);

        return $message;
    }
}
