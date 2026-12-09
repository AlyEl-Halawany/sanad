<?php

namespace App\Http\Controllers;

use App\Actions\AssignConversation;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConversationAssigneeController extends Controller
{
    public function store(Request $request, Conversation $conversation, AssignConversation $assign): RedirectResponse
    {
        $this->authorize('assign', $conversation);

        $validated = $request->validate([
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $assignee = isset($validated['assignee_id']) ? User::query()->find($validated['assignee_id']) : null;
        $assign->handle($conversation, $assignee);

        return redirect()->route('inbox.show', $conversation);
    }
}
