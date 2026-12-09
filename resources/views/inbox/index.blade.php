@extends('layouts.app')

@section('title', __('inbox.title'))
@section('main_class', '')

@section('content')
    <div
        class="flex h-[calc(100vh-3.5rem)]"
        x-data="inbox({
            conversationId: {{ $selected?->id ?? 'null' }},
            lastDraftId: {{ $drafts->first()?->id ?? 'null' }},
        })"
        data-thread="{{ $selected ? route('inbox.thread', $selected) : '' }}"
        data-draft-store="{{ $selected ? route('inbox.drafts.store', $selected) : '' }}"
        data-draft-latest="{{ $selected ? route('inbox.drafts.latest', $selected) : '' }}"
        data-draft-show="{{ $selected ? route('inbox.drafts.show', [$selected, '__DRAFT__']) : '' }}"
    >
        <aside class="flex w-[390px] shrink-0 flex-col border-e border-line bg-surface/70">
            <div class="border-b border-line px-4 pb-3 pt-4">
                <div class="flex items-baseline justify-between">
                    <h1 class="text-[15px] font-semibold tracking-tight">{{ __('inbox.title') }}</h1>
                    <span class="flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-widest" :class="live ? 'text-ok' : 'text-ink-faint'">
                        <span class="h-1.5 w-1.5 rounded-full" :class="live ? 'bg-ok' : 'bg-line-strong'"></span>
                        <span x-text="live ? '{{ __('app.live') }}' : '{{ __('app.offline') }}'"></span>
                    </span>
                </div>

                <form method="GET" action="{{ route('inbox.index') }}" class="mt-3">
                    <input type="hidden" name="view" value="{{ $view }}">
                    <input name="q" value="{{ $search }}" class="field py-1.5 text-[13px]" placeholder="{{ __('inbox.search') }}">
                </form>

                <div class="mt-3 flex flex-wrap items-center gap-1.5">
                    @foreach (['open', 'mine', 'unassigned', 'breached', 'snoozed', 'resolved'] as $tab)
                        <a
                            href="{{ route('inbox.index', ['view' => $tab]) }}"
                            class="chip {{ $view === $tab ? 'border-ink bg-ink text-surface' : 'hover:border-line-strong' }}"
                        >
                            {{ __('inbox.views.'.$tab) }}
                            @if (isset($counts[$tab]))
                                <span class="font-mono text-[10px] opacity-70">{{ $counts[$tab] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>

            <ul id="conversation-list" class="flex-1 divide-y divide-line overflow-y-auto">
                @forelse ($conversations as $conversation)
                    @include('inbox.partials.row', ['conversation' => $conversation])
                @empty
                    <li class="px-5 py-8 text-[13px] leading-relaxed text-ink-faint">{{ __('inbox.empty_list') }}</li>
                @endforelse
            </ul>
        </aside>

        <section class="flex min-w-0 flex-1 flex-col bg-canvas">
            @if ($selected)
                <header class="border-b border-line bg-surface px-6 pb-4 pt-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.14em] text-ink-faint">
                                <span>{{ $selected->reference }}</span>
                                <span>·</span>
                                <span>{{ $selected->channel->label() }}</span>
                                <span>·</span>
                                <span>{{ $selected->created_at?->isoFormat('D MMM YYYY، HH:mm') }}</span>
                            </div>
                            <h2 class="mt-1.5 truncate text-[19px] font-semibold leading-tight tracking-tight">{{ $selected->subject }}</h2>
                            <p class="mt-1 text-[13px] text-ink-soft">
                                {{ $selected->contact?->name ?? __('inbox.no_contact') }}
                                @if ($selected->contact?->email)
                                    <span class="text-ink-faint">·</span> <span dir="ltr">{{ $selected->contact->email }}</span>
                                @endif
                                @if ($selected->contact?->phone)
                                    <span class="text-ink-faint">·</span> <span dir="ltr">{{ $selected->contact->phone }}</span>
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-col items-end gap-2">
                            <div class="flex items-center gap-1.5">
                                <span class="chip {{ $selected->status->isOpen() ? 'border-ok text-ok' : '' }}">{{ $selected->status->label() }}</span>
                                <span class="chip {{ $selected->priority->value === 'urgent' ? 'border-bad text-bad' : '' }}">{{ $selected->priority->label() }}</span>
                                @include('inbox.partials.sla-badge', ['conversation' => $selected])
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-1.5">
                                <form method="POST" action="{{ route('inbox.assignee.store', $selected) }}">
                                    @csrf
                                    <select name="assignee_id" onchange="this.form.submit()" class="rounded-md border border-line bg-surface px-2 py-1 text-[12px] text-ink-soft">
                                        <option value="">{{ __('inbox.unassigned') }}</option>
                                        @foreach ($agents as $agent)
                                            <option value="{{ $agent->id }}" @selected($selected->assignee_id === $agent->id)>{{ $agent->name }}</option>
                                        @endforeach
                                    </select>
                                </form>

                                @if ($selected->status->isOpen())
                                    <form method="POST" action="{{ route('inbox.status.store', $selected) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="resolved">
                                        <button class="btn text-[12px]">{{ __('inbox.resolve') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('inbox.status.store', $selected) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="open">
                                        <button class="btn text-[12px]">{{ __('inbox.reopen') }}</button>
                                    </form>
                                @endif

                                <details class="relative">
                                    <summary class="btn cursor-pointer list-none text-[12px]">{{ __('inbox.snooze') }}</summary>
                                    <div class="absolute end-0 z-20 mt-1 w-32 rounded-md border border-line bg-surface p-1 shadow-sm">
                                        @foreach ([1 => __('inbox.snooze_day'), 3 => __('inbox.snooze_three_days'), 7 => __('inbox.snooze_week')] as $hours => $label)
                                            <form method="POST" action="{{ route('inbox.status.store', $selected) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="snoozed">
                                                <input type="hidden" name="snooze_hours" value="{{ $hours * 24 }}">
                                                <button class="w-full rounded px-2 py-1 text-start text-[12px] hover:bg-surface-2">{{ $label }}</button>
                                            </form>
                                        @endforeach
                                    </div>
                                </details>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-1">
                                @foreach ($selected->tags as $tag)
                                    <form method="POST" action="{{ route('inbox.tags.destroy', [$selected, $tag]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="chip hover:border-bad hover:text-bad">#{{ $tag->name }}</button>
                                    </form>
                                @endforeach
                                <form method="POST" action="{{ route('inbox.tags.store', $selected) }}" class="flex items-center gap-1">
                                    @csrf
                                    <input name="name" placeholder="{{ __('inbox.add_tag') }}" class="w-24 rounded-md border border-line bg-transparent px-2 py-0.5 text-[11px] focus:border-accent focus:outline-none">
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <div id="messages" class="flex-1 overflow-y-auto px-6 py-6">
                    @include('inbox.partials.messages', ['selected' => $selected])
                </div>

                <div class="border-t border-line bg-surface px-6 py-4" x-data="{ tab: 'reply' }">
                    <div id="draft-panel">@include('inbox.partials.draft', ['draft' => $drafts->first()])</div>

                    <div class="mb-2 flex items-center gap-2">
                        <div class="flex items-center gap-1 rounded-md border border-line p-0.5">
                            <button type="button" class="rounded px-2 py-0.5 text-[12px]" :class="tab === 'reply' ? 'bg-ink text-surface' : 'text-ink-soft'" x-on:click="tab = 'reply'">{{ __('inbox.reply') }}</button>
                            <button type="button" class="rounded px-2 py-0.5 text-[12px]" :class="tab === 'note' ? 'bg-ink text-surface' : 'text-ink-soft'" x-on:click="tab = 'note'">{{ __('inbox.note') }}</button>
                        </div>

                        <button type="button" class="btn text-[12px]" x-on:click="generateDraft()" x-bind:disabled="drafting">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.3"><path d="M8 1.5 9.4 5.6 13.5 7 9.4 8.4 8 12.5 6.6 8.4 2.5 7 6.6 5.6Z"/><path d="M12.5 11.5 13 13l1.5.5-1.5.5-.5 1.5-.5-1.5L10.5 14l1.5-.5Z"/></svg>
                            <span x-text="drafting ? '{{ __('inbox.drafting') }}' : '{{ __('inbox.draft') }}'"></span>
                        </button>

                        <select class="rounded-md border border-line bg-surface px-2 py-1 text-[12px] text-ink-soft" onchange="var t=document.getElementById('reply-body'); if(this.value){ t.value = this.value; t.focus(); } this.selectedIndex=0;">
                            <option value="">{{ __('inbox.canned') }}</option>
                            @foreach ($cannedReplies as $canned)
                                <option value="{{ $canned->body() }}">{{ $canned->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <form method="POST" action="{{ route('inbox.replies.store', $selected) }}" x-show="tab === 'reply'">
                        @csrf
                        <textarea id="reply-body" name="body" rows="5" class="field resize-none leading-relaxed" placeholder="{{ __('inbox.reply_placeholder') }}">{{ old('body') }}</textarea>
                        @error('body')
                            <p class="mt-1 text-[12px] text-bad">{{ $message }}</p>
                        @enderror
                        <div class="mt-3 flex items-center justify-between">
                            <p class="font-mono text-[10px] uppercase tracking-widest text-ink-faint">{{ __('inbox.shortcut_list') }}</p>
                            <button type="submit" class="btn btn-primary">{{ __('inbox.send') }}</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('inbox.notes.store', $selected) }}" x-show="tab === 'note'" x-cloak>
                        @csrf
                        <textarea name="body" rows="4" class="field resize-none border-warn/40 bg-warn-soft/40 leading-relaxed" placeholder="{{ __('inbox.note_placeholder') }}"></textarea>
                        <div class="mt-3 flex items-center justify-between">
                            <p class="text-[11px] text-ink-faint">{{ __('inbox.note_hint') }}</p>
                            <button type="submit" class="btn">{{ __('inbox.save_note') }}</button>
                        </div>
                    </form>
                </div>
            @else
                <div class="grid flex-1 place-items-center text-[14px] text-ink-faint">{{ __('inbox.empty_thread') }}</div>
            @endif
        </section>

        <div
            x-show="toast"
            x-transition
            class="pointer-events-none fixed bottom-6 end-6 z-40 rounded-md border border-line bg-ink px-4 py-2 text-[12px] text-surface shadow-lg"
        >
            <span x-text="toast"></span>
        </div>
    </div>
@endsection
