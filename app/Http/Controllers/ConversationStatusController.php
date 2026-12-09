<?php

namespace App\Http\Controllers;

use App\Actions\ChangeConversationStatus;
use App\Enums\ConversationStatus;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConversationStatusController extends Controller
{
    public function store(Request $request, Conversation $conversation, ChangeConversationStatus $change): RedirectResponse
    {
        $this->authorize('update', $conversation);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(ConversationStatus::class)],
            'snooze_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
        ]);

        $status = ConversationStatus::from((string) $validated['status']);
        $snoozeUntil = $status === ConversationStatus::Snoozed
            ? now()->addHours((int) ($validated['snooze_hours'] ?? 24))
            : null;

        $change->handle($conversation, $status, $request->user(), $snoozeUntil);

        return redirect()->route('inbox.show', $conversation);
    }
}
