@extends('layouts.app')

@section('title', __('reports.title'))

@section('content')
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ __('reports.title') }}</h1>
                <p class="mt-1 text-[14px] text-ink-soft">{{ __('reports.subtitle') }}</p>
            </div>
            <div class="flex items-center gap-1.5">
                @foreach ([7, 30, 90] as $range)
                    <a href="{{ route('reports.index', ['days' => $range]) }}" class="chip {{ $days === $range ? 'border-ink bg-ink text-surface' : '' }}">{{ __('reports.range_'.$range) }}</a>
                @endforeach
            </div>
        </div>

        <div class="mt-8 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line lg:grid-cols-4">
            @php
                $tiles = [
                    ['label' => __('reports.volume'), 'value' => $summary['volume'], 'note' => __('reports.open_now').': '.$summary['open']],
                    ['label' => __('reports.first_response'), 'value' => $summary['first_response_minutes'] !== null ? __('reports.minutes', ['count' => $summary['first_response_minutes']]) : '—', 'note' => 'median'],
                    ['label' => __('reports.resolution'), 'value' => $summary['resolution_minutes'] !== null ? __('reports.minutes', ['count' => $summary['resolution_minutes']]) : '—', 'note' => 'median'],
                    ['label' => __('reports.sla_compliance'), 'value' => $summary['sla_compliance'] !== null ? number_format($summary['sla_compliance'] * 100, 0).'%' : '—', 'note' => __('reports.breaches').': '.$summary['breaches']],
                ];
            @endphp

            @foreach ($tiles as $tile)
                <div class="bg-surface px-5 py-4">
                    <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-ink-faint">{{ $tile['label'] }}</p>
                    <p class="mt-1.5 text-[26px] font-semibold leading-none tabular-nums tracking-tight">{{ $tile['value'] }}</p>
                    <p class="mt-2 text-[11px] text-ink-faint">{{ $tile['note'] }}</p>
                </div>
            @endforeach
        </div>

        <section class="mt-8 rounded-lg border border-line bg-surface p-6">
            <div class="flex items-baseline justify-between">
                <h2 class="text-[15px] font-semibold">{{ __('reports.daily_volume') }}</h2>
                <div class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.12em] text-ink-faint">
                    <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-ink"></span>{{ __('reports.created') }}</span>
                    <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-sm bg-accent"></span>{{ __('reports.resolved') }}</span>
                </div>
            </div>

            @php($max = max(1, $series->max(fn ($row) => max($row['total'], $row['resolved']))))
            <div class="mt-6 flex h-40 items-end gap-2">
                @foreach ($series as $row)
                    <div class="group flex flex-1 flex-col items-center justify-end gap-1" title="{{ $row['day'] }} · {{ $row['total'] }} / {{ $row['resolved'] }}">
                        <div class="flex w-full items-end justify-center gap-0.5">
                            <div class="w-1/2 rounded-t-sm bg-ink/85" style="height: {{ max(2, (int) round(($row['total'] / $max) * 130)) }}px"></div>
                            <div class="w-1/2 rounded-t-sm bg-accent/80" style="height: {{ max(2, (int) round(($row['resolved'] / $max) * 130)) }}px"></div>
                        </div>
                        <span class="font-mono text-[9px] text-ink-faint">{{ \Illuminate\Support\Carbon::parse($row['day'])->isoFormat('D/M') }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
            <section class="rounded-lg border border-line bg-surface p-6">
                <h2 class="text-[15px] font-semibold">{{ __('reports.by_agent') }}</h2>
                <table class="mt-4 w-full text-[13px]">
                    <thead>
                        <tr class="border-b border-line font-mono text-[10px] uppercase tracking-[0.12em] text-ink-faint">
                            <th class="pb-2 text-start font-normal">{{ __('reports.agent') }}</th>
                            <th class="pb-2 text-end font-normal">{{ __('reports.handled') }}</th>
                            <th class="pb-2 text-end font-normal">{{ __('reports.replies') }}</th>
                            <th class="pb-2 text-end font-normal">{{ __('reports.first_response') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($agents as $agent)
                            <tr>
                                <td class="py-2.5">{{ $agent['agent'] }}</td>
                                <td class="py-2.5 text-end tabular-nums">{{ $agent['handled'] }}</td>
                                <td class="py-2.5 text-end tabular-nums">{{ $agent['replies'] }}</td>
                                <td class="py-2.5 text-end tabular-nums">{{ $agent['first_response_minutes'] !== null ? __('reports.minutes', ['count' => $agent['first_response_minutes']]) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>

            <div class="space-y-6">
                <section class="rounded-lg border border-line bg-surface p-6">
                    <h2 class="text-[15px] font-semibold">{{ __('reports.draft_acceptance') }}</h2>
                    <p class="mt-2 text-[26px] font-semibold tabular-nums tracking-tight">
                        {{ $summary['draft_acceptance'] !== null ? number_format($summary['draft_acceptance'] * 100, 0).'%' : '—' }}
                    </p>
                    <p class="mt-1 text-[11px] text-ink-faint">{{ __('reports.drafts_sent', ['count' => $summary['drafts_sent']]) }}</p>
                </section>

                <section class="rounded-lg border border-line bg-surface p-6">
                    <h2 class="text-[15px] font-semibold">{{ __('reports.retrieval_quality') }}</h2>
                    @if ($evaluation)
                        <dl class="mt-3 space-y-1.5 text-[13px]">
                            <div class="flex justify-between"><dt class="text-ink-soft">{{ __('reports.recall', ['k' => $evaluation->k]) }}</dt><dd class="font-mono tabular-nums">{{ number_format($evaluation->recall_at_k, 3) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-soft">{{ __('reports.mrr') }}</dt><dd class="font-mono tabular-nums">{{ number_format($evaluation->mrr, 3) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-soft">{{ __('reports.citation_precision') }}</dt><dd class="font-mono tabular-nums">{{ number_format($evaluation->citation_precision, 3) }}</dd></div>
                        </dl>
                        <p class="mt-3 font-mono text-[10px] text-ink-faint">{{ __('reports.last_eval', ['time' => $evaluation->ran_at?->diffForHumans()]) }} · {{ $evaluation->question_count }} q</p>
                    @else
                        <p class="mt-2 text-[12px] text-ink-faint">{{ __('reports.no_eval') }}</p>
                    @endif
                </section>

                <section class="rounded-lg border border-line bg-surface p-6">
                    <h2 class="text-[15px] font-semibold">{{ __('reports.top_articles') }}</h2>
                    <ul class="mt-3 space-y-2">
                        @forelse ($topArticles as $article)
                            <li class="flex items-baseline justify-between gap-3 text-[13px]">
                                <span class="truncate text-ink-soft">{{ $article['title'] }}</span>
                                <span class="font-mono text-[11px] text-ink-faint">{{ $article['chunks'] }}</span>
                            </li>
                        @empty
                            <li class="text-[12px] text-ink-faint">—</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </div>
    </div>
@endsection
