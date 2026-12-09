<?php

namespace App\Events;

use App\Models\ReplyDraft;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DraftReady implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ReplyDraft $draft)
    {
    }

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('conversation.'.$this->draft->conversation_id)];
    }

    public function broadcastAs(): string
    {
        return 'draft.ready';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->draft->conversation_id,
            'draft' => [
                'id' => $this->draft->id,
                'body' => $this->draft->body,
                'grounded' => $this->draft->grounded,
                'top_score' => $this->draft->top_score,
                'provider' => $this->draft->provider,
                'citations' => $this->draft->citations ?? [],
                'latency_ms' => $this->draft->latency_ms,
            ],
        ];
    }
}
