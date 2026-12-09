<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\User;
use App\Services\Drafting\DraftComposer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Retrieval and drafting run off the request so the agent panel stays
 * responsive; the finished draft arrives over the websocket.
 */
class GenerateReplyDraft implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public int $conversationId,
        public ?int $userId = null,
        public ?string $instruction = null,
    ) {
    }

    public function handle(DraftComposer $composer): void
    {
        $conversation = Conversation::query()->find($this->conversationId);
        if ($conversation === null) {
            return;
        }

        $user = $this->userId !== null ? User::query()->find($this->userId) : null;

        $composer->compose($conversation, $user, $this->instruction);
    }
}
