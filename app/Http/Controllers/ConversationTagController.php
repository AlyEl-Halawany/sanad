<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ConversationTagController extends Controller
{
    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('update', $conversation);

        $validated = $request->validate(['name' => ['required', 'string', 'max:40']]);

        $tag = Tag::query()->firstOrCreate(
            ['name' => Str::lower(trim((string) $validated['name']))],
            ['color' => '#8a7f72'],
        );

        $conversation->tags()->syncWithoutDetaching([$tag->id]);

        return redirect()->route('inbox.show', $conversation);
    }

    public function destroy(Conversation $conversation, Tag $tag): RedirectResponse
    {
        $this->authorize('update', $conversation);

        $conversation->tags()->detach($tag->id);

        return redirect()->route('inbox.show', $conversation);
    }
}
