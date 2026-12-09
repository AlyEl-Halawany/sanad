@extends('layouts.app')

@section('title', __('kb.title'))

@section('content')
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ __('kb.title') }}</h1>
                <p class="mt-1 text-[14px] text-ink-soft">{{ __('kb.subtitle') }}</p>
            </div>

            <form method="GET" action="{{ route('kb.index') }}" class="flex items-center gap-2">
                <input name="q" value="{{ $search }}" class="field w-64 py-1.5 text-[13px]" placeholder="{{ __('kb.search') }}">
                <button class="btn text-[13px]">↵</button>
            </form>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-4">
            @foreach ([
                ['label' => __('kb.articles'), 'value' => $stats['articles']],
                ['label' => __('kb.published'), 'value' => $stats['published']],
                ['label' => __('kb.chunks'), 'value' => $stats['chunks']],
                ['label' => __('kb.indexed'), 'value' => $stats['indexed']],
            ] as $stat)
                <div class="bg-surface px-5 py-4">
                    <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-faint">{{ $stat['label'] }}</p>
                    <p class="mt-1.5 text-2xl font-semibold tabular-nums tracking-tight">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>

        <ul class="mt-6 divide-y divide-line rounded-lg border border-line bg-surface">
            @forelse ($articles as $article)
                <li>
                    <a href="{{ route('kb.show', $article) }}" class="flex items-start justify-between gap-4 px-5 py-4 hover:bg-surface-2">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="chip {{ $article->status === 'published' ? 'border-ok/40 text-ok' : 'border-warn/50 text-warn' }}">
                                    {{ $article->status === 'published' ? __('kb.status_published') : __('kb.status_draft') }}
                                </span>
                                <span class="font-mono text-[10px] uppercase tracking-[0.12em] text-ink-faint">{{ $article->locale }}</span>
                                @if ($article->category)
                                    <span class="text-[11px] text-ink-faint">· {{ $article->category->name() }}</span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-[15px] font-medium">{{ $article->title }}</p>
                            <p class="mt-0.5 line-clamp-1 text-[12.5px] text-ink-faint">{{ $article->summary }}</p>
                        </div>
                        <div class="shrink-0 text-end">
                            <p class="font-mono text-[11px] text-ink-soft">{{ __('kb.chunk_count', ['count' => $article->chunk_count]) }}</p>
                            <p class="mt-1 font-mono text-[10px] text-ink-faint">{{ $article->updated_at?->isoFormat('D MMM') }}</p>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-5 py-8 text-[13px] text-ink-faint">{{ __('kb.empty') }}</li>
            @endforelse
        </ul>

        <div class="mt-4">{{ $articles->links() }}</div>
    </div>
@endsection
