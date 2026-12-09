<?php

namespace App\Http\Controllers;

use App\Actions\AddInternalNote;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConversationNoteController extends Controller
{
    public function store(Request $request, Conversation $conversation, AddInternalNote $addNote): RedirectResponse
    {
        $this->authorize('update', $conversation);

        $validated = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $addNote->handle($conversation, $request->user(), (string) $validated['body']);

        return redirect()->route('inbox.show', $conversation);
    }
}
