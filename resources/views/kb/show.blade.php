@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 font-mono text-[10px] uppercase tracking-[0.14em] text-ink-faint">
                    <span>{{ $article->status === 'published' ? __('kb.status_published') : __('kb.status_draft') }}</span>
                    <span>·</span>
                    <span>{{ $article->locale }}</span>
                    <span>·</span>
                    <span>{{ __('kb.chunk_count', ['count' => $article->chunk_count]) }}</span>
                    @if ($article->indexed_at)
                        <span>·</span>
                        <span>{{ __('kb.updated', ['time' => $article->indexed_at->diffForHumans()]) }}</span>
                    @else
                        <span>·</span>
                        <span class="text-warn">{{ __('kb.not_indexed') }}</span>
                    @endif
                </div>
                <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $article->title }}</h1>
                @if ($article->summary)
                    <p class="mt-1 text-[14px] text-ink-soft">{{ $article->summary }}</p>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('kb.edit', $article) }}" class="btn text-[13px]">{{ __('kb.edit') }}</a>
                <form method="POST" action="{{ route('kb.reindex', $article) }}">
                    @csrf
                    <button class="btn text-[13px]">{{ __('kb.reindex') }}</button>
                </form>
            </div>
        </div>

        <article class="prose-sand mt-8 rounded-lg border border-line bg-surface px-7 py-6">
            {!! \App\Support\Markdown::toHtml($article->body) !!}
        </article>

        <section class="mt-8">
            <div class="flex items-baseline justify-between">
                <h2 class="text-[15px] font-semibold">{{ __('kb.chunks_title') }}</h2>
                <p class="text-[12px] text-ink-faint">{{ __('kb.retrieval_note') }}</p>
            </div>

            <div class="mt-3 space-y-2">
                @foreach ($article->chunks as $chunk)
                    <div class="rounded-md border border-line bg-surface px-4 py-3">
                        <div class="flex items-center justify-between font-mono text-[10px] uppercase tracking-[0.12em] text-ink-faint">
                            <span>{{ __('kb.chunk_n', ['n' => $chunk->position + 1]) }}</span>
                            <span>{{ __('kb.tokens', ['count' => $chunk->token_count]) }} · {{ $chunk->embedding_dim ?? 0 }}d</span>
                        </div>
                        <p class="mt-1.5 line-clamp-3 text-[13px] leading-relaxed text-ink-soft">{{ $chunk->content }}</p>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
