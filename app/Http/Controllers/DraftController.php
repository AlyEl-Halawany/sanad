<?php

namespace App\Http\Controllers;

use App\Enums\DraftFeedback;
use App\Http\Requests\StoreDraftRequest;
use App\Jobs\GenerateReplyDraft;
use App\Models\Conversation;
use App\Models\ReplyDraft;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DraftController extends Controller
{
    /**
     * Queue the retrieval + drafting work. The finished draft comes back over the
     * websocket; the panel also has a polling fallback for the first load.
     */
    public function store(StoreDraftRequest $request, Conversation $conversation): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $conversation);

        GenerateReplyDraft::dispatch(
            $conversation->id,
            $request->user()?->id,
            $request->validated('instruction'),
        );

        if ($request->expectsJson()) {
            return response()->json(['queued' => true], 202);
        }

        return redirect()->route('inbox.show', $conversation);
    }

    public function show(Conversation $conversation, ReplyDraft $draft): View
    {
        $this->authorize('update', $conversation);
        abort_unless($draft->conversation_id === $conversation->id, 404);

        return view('inbox.partials.draft', ['draft' => $draft, 'selected' => $conversation]);
    }

    public function latest(Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $draft = $conversation->drafts()->latest()->first();

        return response()->json([
            'draft' => $draft === null ? null : [
                'id' => $draft->id,
                'body' => $draft->body,
                'grounded' => $draft->grounded,
                'citations' => $draft->citations,
                'created_at' => $draft->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function feedback(Request $request, Conversation $conversation, ReplyDraft $draft): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $conversation);
        abort_unless($draft->conversation_id === $conversation->id, 404);

        $validated = $request->validate([
            'feedback' => ['required', 'in:accepted,edited,rejected'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $draft->forceFill([
            'feedback' => DraftFeedback::from((string) $validated['feedback']),
            'feedback_note' => $validated['note'] ?? null,
            'feedback_at' => now(),
        ])->save();

        if ($request->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return redirect()->route('inbox.show', $conversation);
    }
}
