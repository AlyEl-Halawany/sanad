@if ($draft)
    <div class="mb-3 rounded-md border {{ $draft->grounded ? 'border-accent/35 bg-accent-soft/35' : 'border-warn/45 bg-warn-soft/50' }} p-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.12em] {{ $draft->grounded ? 'text-accent' : 'text-warn' }}">
                <span>{{ __('inbox.draft_ready') }}</span>
                <span>·</span>
                <span>{{ $draft->provider }}/{{ $draft->model }}</span>
                <span>·</span>
                <span>{{ $draft->latency_ms }} ms</span>
            </div>
            <span class="text-[11px] {{ $draft->grounded ? 'text-ink-soft' : 'text-warn' }}">
                {{ $draft->grounded ? __('inbox.draft_grounded', ['count' => count($draft->citations ?? [])]) : __('inbox.draft_ungrounded') }}
            </span>
        </div>

        <textarea id="draft-body" rows="3" class="field mt-2 max-h-28 resize-none text-[13px] leading-relaxed">{{ $draft->body }}</textarea>

        @if (! empty($draft->citations))
            <details class="mt-2" open>
                <summary class="cursor-pointer font-mono text-[10px] uppercase tracking-[0.12em] text-ink-faint">{{ __('inbox.citations') }} · {{ count($draft->citations) }}</summary>
                <div class="mt-1 max-h-28 space-y-1 overflow-y-auto">
                @foreach ($draft->citations as $citation)
                    <a href="{{ route('kb.show', $citation['article_slug']) }}" class="block rounded border border-line bg-surface/70 px-2.5 py-1.5 hover:border-line-strong">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="truncate text-[12px] font-medium">{{ $citation['title'] }}</span>
                            <span class="shrink-0 font-mono text-[10px] text-ink-faint">{{ __('inbox.citation_score') }} {{ number_format((float) $citation['score'], 2) }}</span>
                        </div>
                        <p class="mt-0.5 line-clamp-2 text-[11.5px] leading-relaxed text-ink-faint">{{ $citation['quote'] }}</p>
                    </a>
                @endforeach
                </div>
            </details>
        @endif

        <div class="mt-2 flex flex-wrap items-center gap-1.5">
            <button
                type="button"
                class="btn text-[12px]"
                onclick="var d=document.getElementById('draft-body'), t=document.getElementById('reply-body'); if(d&&t){ t.value = d.value; t.focus(); }"
            >{{ __('inbox.use_draft') }}</button>

            <form method="POST" action="{{ route('inbox.drafts.feedback', [$selected, $draft]) }}">
                @csrf
                <input type="hidden" name="feedback" value="accepted">
                <button class="btn-ghost btn text-[12px]">{{ __('inbox.accept') }}</button>
            </form>

            <form method="POST" action="{{ route('inbox.drafts.feedback', [$selected, $draft]) }}">
                @csrf
                <input type="hidden" name="feedback" value="rejected">
                <button class="btn-ghost btn text-[12px]">{{ __('inbox.reject') }}</button>
            </form>

            <span class="ms-auto font-mono text-[10px] text-ink-faint">{{ $draft->created_at?->isoFormat('HH:mm') }}</span>
        </div>
    </div>
@endif
