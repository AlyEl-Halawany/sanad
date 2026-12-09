<?php

namespace App\Console\Commands;

use App\Enums\ConversationStatus;
use App\Models\Conversation;
use Illuminate\Console\Command;

class WakeSnoozedConversations extends Command
{
    protected $signature = 'sanad:snooze-wake';

    protected $description = 'Return snoozed conversations to the inbox when their snooze expires';

    public function handle(): int
    {
        $woken = Conversation::query()
            ->where('status', ConversationStatus::Snoozed->value)
            ->whereNotNull('snoozed_until')
            ->where('snoozed_until', '<=', now())
            ->update([
                'status' => ConversationStatus::Open->value,
                'snoozed_until' => null,
                'updated_at' => now(),
            ]);

        $this->info(sprintf('Woke %d conversation(s).', $woken));

        return self::SUCCESS;
    }
}
