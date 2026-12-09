<?php

namespace App\Http\Controllers;

use App\Enums\ConversationStatus;
use App\Models\CannedReply;
use App\Models\Conversation;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request, ?Conversation $conversation = null): View
    {
        $user = $request->user();
        $view = (string) $request->query('view', 'open');
        $search = trim((string) $request->query('q', ''));
        $tag = (string) $request->query('tag', '');

        $conversations = $this->query($user, $view, $search, $tag)
            ->with(['contact', 'assignee', 'tags', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->limit(100)
            ->get();

        $selected = $conversation;
        if ($selected === null && $conversations->isNotEmpty()) {
            $selected = $conversations->first();
        }

        $selected?->load([
            'contact',
            'assignee',
            'tags',
            'messages.author',
            'escalations',
            'slaPolicy',
        ]);

        return view('inbox.index', [
            'conversations' => $conversations,
            'selected' => $selected,
            'view' => $view,
            'search' => $search,
            'tag' => $tag,
            'counts' => $this->counts($user),
            'tags' => Tag::query()->orderBy('name')->get(),
            'agents' => User::query()->where('is_active', true)->orderBy('name')->get(),
            'cannedReplies' => CannedReply::query()->orderBy('title')->get(),
            'drafts' => $selected?->drafts()->latest()->limit(5)->get() ?? collect(),
        ]);
    }

    public function thread(Conversation $conversation): View
    {
        $this->authorize('view', $conversation);

        $conversation->load(['contact', 'assignee', 'tags', 'messages.author', 'escalations', 'slaPolicy']);

        return view('inbox.partials.messages', ['selected' => $conversation]);
    }

    public function row(Conversation $conversation): View
    {
        $this->authorize('view', $conversation);

        $conversation->load(['contact', 'assignee', 'tags', 'latestMessage']);

        return view('inbox.partials.row', ['conversation' => $conversation]);
    }

    /**
     * @return Builder<Conversation>
     */
    private function query(User $user, string $view, string $search, string $tag): Builder
    {
        $query = Conversation::query();

        match ($view) {
            'mine' => $query->where('assignee_id', $user->id)->whereIn('status', ConversationStatus::active()),
            'unassigned' => $query->whereNull('assignee_id')->whereIn('status', ConversationStatus::active()),
            'breached' => $query->whereIn('status', ConversationStatus::active())->overdue(),
            'snoozed' => $query->where('status', ConversationStatus::Snoozed->value),
            'resolved' => $query->whereIn('status', [ConversationStatus::Resolved->value, ConversationStatus::Closed->value]),
            'all' => $query,
            default => $query->whereIn('status', ConversationStatus::active()),
        };

        if ($search !== '') {
            $query->where(function (Builder $inner) use ($search) {
                $inner->where('subject', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhereHas('contact', fn (Builder $c) => $c->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if ($tag !== '') {
            $query->whereHas('tags', fn (Builder $t) => $t->where('name', $tag));
        }

        return $query;
    }

    /**
     * @return array<string, int>
     */
    private function counts(User $user): array
    {
        return [
            'open' => Conversation::query()->whereIn('status', ConversationStatus::active())->count(),
            'mine' => Conversation::query()->where('assignee_id', $user->id)->whereIn('status', ConversationStatus::active())->count(),
            'unassigned' => Conversation::query()->whereNull('assignee_id')->whereIn('status', ConversationStatus::active())->count(),
            'breached' => Conversation::query()->whereIn('status', ConversationStatus::active())->overdue()->count(),
        ];
    }
}
