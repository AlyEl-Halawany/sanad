@extends('layouts.app')

@section('title', __('settings.canned_title'))

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('settings.sla') }}" class="nav-link">{{ __('settings.sla_title') }}</a>
            <a href="{{ route('settings.canned') }}" class="nav-link" aria-current="page">{{ __('settings.canned_title') }}</a>
        </div>

        <h1 class="mt-6 text-2xl font-semibold tracking-tight">{{ __('settings.canned_title') }}</h1>
        <p class="mt-1 text-[14px] text-ink-soft">{{ __('settings.canned_subtitle') }}</p>

        <ul class="mt-6 divide-y divide-line rounded-lg border border-line bg-surface">
            @foreach ($replies as $reply)
                <li class="flex items-start justify-between gap-4 px-5 py-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-[14px] font-medium">{{ $reply->title }}</span>
                            <span class="chip font-mono">{{ $reply->shortcut }}</span>
                            <span class="text-[11px] text-ink-faint">{{ __('settings.usage', ['count' => $reply->usage_count]) }}</span>
                        </div>
                        <p class="mt-1 line-clamp-2 text-[12.5px] leading-relaxed text-ink-faint">{{ $reply->body_ar }}</p>
                    </div>
                    <form method="POST" action="{{ route('settings.canned.destroy', $reply) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn-ghost btn text-[12px]">{{ __('settings.delete') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>

        <form method="POST" action="{{ route('settings.canned.store') }}" class="mt-6 rounded-lg border border-line bg-surface p-5">
            @csrf
            <h2 class="text-[15px] font-semibold">{{ __('settings.canned_new') }}</h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-[11px] font-medium text-ink-soft">{{ __('settings.title_field') }}</label>
                    <input name="title" class="field mt-1 py-1.5 text-[13px]" required>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-ink-soft">{{ __('settings.shortcut') }}</label>
                    <input name="shortcut" class="field mt-1 py-1.5 font-mono text-[13px]" required dir="ltr">
                </div>
            </div>

            <div class="mt-4">
                <label class="block text-[11px] font-medium text-ink-soft">{{ __('settings.body_ar') }}</label>
                <textarea name="body_ar" rows="3" class="field mt-1 text-[13px]" required></textarea>
            </div>

            <div class="mt-3">
                <label class="block text-[11px] font-medium text-ink-soft">{{ __('settings.body_en') }}</label>
                <textarea name="body_en" rows="2" class="field mt-1 text-[13px]" dir="ltr"></textarea>
            </div>

            <div class="mt-4 flex justify-end">
                <button class="btn btn-primary text-[13px]">{{ __('settings.create') }}</button>
            </div>
        </form>
    </div>
@endsection
