@php($active = request()->route('conversation')?->id === $conversation->id)
<li id="row-{{ $conversation->id }}">
    <a
        href="{{ route('inbox.show', $conversation) }}"
        class="block px-4 py-3 transition-colors {{ $active ? 'bg-accent-soft/60' : 'hover:bg-surface-2' }}"
    >
        <div class="flex items-baseline justify-between gap-2">
            <span class="truncate text-[13px] font-medium">{{ $conversation->contact?->name ?? __('inbox.no_contact') }}</span>
            <span class="shrink-0 font-mono text-[10px] text-ink-faint">{{ $conversation->last_message_at?->isoFormat('HH:mm') ?? $conversation->created_at?->isoFormat('D MMM') }}</span>
        </div>
        <div class="mt-0.5 flex items-center gap-1.5">
            @if ($conversation->priority->value === 'urgent')
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-bad"></span>
            @elseif ($conversation->priority->value === 'high')
                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-warn"></span>
            @endif
            <span class="truncate text-[12.5px] text-ink">{{ $conversation->subject }}</span>
        </div>
        <p class="mt-1 line-clamp-2 text-[12px] leading-relaxed text-ink-faint">
            {{ \Illuminate\Support\Str::limit((string) $conversation->latestMessage?->body, 90) }}
        </p>
        <div class="mt-1.5 flex items-center gap-1.5">
            <span class="font-mono text-[9px] uppercase tracking-[0.12em] text-ink-faint">{{ $conversation->reference }}</span>
            @include('inbox.partials.sla-badge', ['conversation' => $conversation, 'compact' => true])
            @foreach ($conversation->tags as $tag)
                <span class="chip py-0 text-[10px]">#{{ $tag->name }}</span>
            @endforeach
        </div>
    </a>
</li>
