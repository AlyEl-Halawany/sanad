<?php

namespace App\Actions;

use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Models\User;
use Carbon\CarbonInterface;

class ChangeConversationStatus
{
    public function handle(Conversation $conversation, ConversationStatus $status, ?User $agent = null, ?CarbonInterface $snoozeUntil = null): Conversation
    {
        $attributes = ['status' => $status];

        if ($status === ConversationStatus::Resolved || $status === ConversationStatus::Closed) {
            $attributes['resolved_at'] = now();
            $attributes['snoozed_until'] = null;
        }

        if ($status === ConversationStatus::Open || $status === ConversationStatus::Pending) {
            $attributes['resolved_at'] = null;
        }

        if ($status === ConversationStatus::Snoozed) {
            $attributes['snoozed_until'] = $snoozeUntil ?? now()->addDay();
        }

        if ($agent !== null && $conversation->assignee_id === null) {
            $attributes['assignee_id'] = $agent->id;
        }

        $conversation->forceFill($attributes)->save();

        return $conversation->refresh();
    }
}
