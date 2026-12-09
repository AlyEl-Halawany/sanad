<?php

namespace App\Events;

use App\Models\Conversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Conversation $conversation)
    {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('inbox')];
    }

    public function broadcastAs(): string
    {
        return 'conversation.created';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->conversation->loadMissing(['contact', 'assignee']);

        return [
            'id' => $this->conversation->id,
            'reference' => $this->conversation->reference,
            'subject' => $this->conversation->subject,
            'status' => $this->conversation->status->value,
            'priority' => $this->conversation->priority->value,
            'channel' => $this->conversation->channel->value,
            'contact' => $this->conversation->contact?->name,
            'preview' => mb_substr((string) $this->conversation->latestMessage?->body, 0, 120),
            'last_message_at' => $this->conversation->last_message_at?->toIso8601String(),
            'url' => route('inbox.show', $this->conversation, absolute: false),
        ];
    }
}
