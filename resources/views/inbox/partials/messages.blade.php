@php($previous = null)
<div class="mx-auto flex max-w-3xl flex-col gap-5">
    @forelse ($selected->messages as $message)
        @if ($previous === null || $message->sent_at->diffInHours($previous) >= 12)
            <div class="flex items-center gap-3">
                <span class="h-px flex-1 bg-line"></span>
                <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-faint">{{ $message->sent_at->isoFormat('D MMMM YYYY') }}</span>
                <span class="h-px flex-1 bg-line"></span>
            </div>
        @endif
        @php($previous = $message->sent_at)

        @if ($message->direction === \App\Enums\MessageDirection::Note)
            <div class="rounded-md border border-dashed border-warn/50 bg-warn-soft/40 px-4 py-3">
                <div class="flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.12em] text-warn">
                    <span>{{ __('inbox.internal') }}</span>
                    <span>·</span>
                    <span>{{ $message->author?->name ?? __('inbox.agent_team') }}</span>
                    <span>·</span>
                    <span>{{ $message->sent_at->isoFormat('HH:mm') }}</span>
                </div>
                <p class="mt-1.5 whitespace-pre-line text-[13.5px] leading-relaxed text-ink">{{ $message->body }}</p>
            </div>
        @elseif ($message->isInbound())
            <div class="flex gap-3">
                <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-full bg-line-strong/60 text-[11px] font-medium text-ink">
                    {{ mb_substr($selected->contact?->name ?? '?', 0, 1) }}
                </span>
                <div class="min-w-0">
                    <div class="flex items-baseline gap-2">
                        <span class="text-[13px] font-medium">{{ $selected->contact?->name ?? __('inbox.customer') }}</span>
                        <span class="font-mono text-[10px] text-ink-faint">{{ $message->sent_at->isoFormat('HH:mm') }}</span>
                    </div>
                    <div class="mt-1 rounded-lg border border-line bg-surface px-4 py-3">
                        <p class="whitespace-pre-line text-[14px] leading-[1.85]">{{ $message->body }}</p>
                        @if (! empty($message->attachments))
                            <div class="mt-3 border-t border-line pt-2">
                                <p class="font-mono text-[10px] uppercase tracking-[0.12em] text-ink-faint">{{ __('inbox.attachments') }}</p>
                                @foreach ($message->attachments as $attachment)
                                    <p class="mt-1 text-[12px] text-ink-soft">{{ $attachment['filename'] ?? 'file' }} <span class="text-ink-faint">· {{ number_format((int) ($attachment['byte_size'] ?? 0) / 1024, 0) }} KB</span></p>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="flex flex-row-reverse gap-3">
                <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-full text-[11px] font-medium text-surface" style="background-color: {{ $message->author?->avatar_color ?? '#7c6a58' }}">
                    {{ mb_substr($message->author?->name ?? __('inbox.you'), 0, 1) }}
                </span>
                <div class="min-w-0">
                    <div class="flex items-baseline gap-2">
                        <span class="text-[13px] font-medium">{{ $message->author?->name ?? __('inbox.you') }}</span>
                        <span class="font-mono text-[10px] text-ink-faint">{{ $message->sent_at->isoFormat('HH:mm') }}</span>
                    </div>
                    <div class="mt-1 rounded-lg border border-accent/25 bg-accent-soft/50 px-4 py-3">
                        <p class="whitespace-pre-line text-[14px] leading-[1.85]">{{ $message->body }}</p>
                    </div>
                </div>
            </div>
        @endif
    @empty
        <p class="text-[13px] text-ink-faint">{{ __('inbox.empty_thread') }}</p>
    @endforelse
</div>
