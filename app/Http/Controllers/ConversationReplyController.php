<?php

namespace App\Http\Controllers;

use App\Actions\PostReply;
use App\Enums\DraftFeedback;
use App\Http\Requests\StoreReplyRequest;
use App\Models\Conversation;
use App\Models\ReplyDraft;
use Illuminate\Http\RedirectResponse;

class ConversationReplyController extends Controller
{
    public function store(StoreReplyRequest $request, Conversation $conversation, PostReply $postReply): RedirectResponse
    {
        $this->authorize('update', $conversation);

        $postReply->handle($conversation, $request->user(), (string) $request->validated('body'));

        if ($request->filled('draft_id')) {
            ReplyDraft::query()
                ->whereKey($request->integer('draft_id'))
                ->where('conversation_id', $conversation->id)
                ->update([
                    'feedback' => DraftFeedback::Accepted->value,
                    'feedback_at' => now(),
                ]);
        }

        return redirect()
            ->route('inbox.show', $conversation)
            ->with('status', __('inbox.reply_sent'));
    }
}
