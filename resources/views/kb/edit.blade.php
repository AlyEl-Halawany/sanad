@extends('layouts.app')

@section('title', __('kb.edit'))

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('kb.edit') }}</h1>
        <p class="mt-1 text-[13px] text-ink-soft">{{ __('kb.body_hint') }}</p>

        <form method="POST" action="{{ route('kb.update', $article) }}" class="mt-6 space-y-4 rounded-lg border border-line bg-surface p-6">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-[12px] font-medium text-ink-soft" for="title">{{ __('kb.title_field') }}</label>
                <input id="title" name="title" value="{{ old('title', $article->title) }}" class="field mt-1.5" required>
                @error('title')<p class="mt-1 text-[12px] text-bad">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="block text-[12px] font-medium text-ink-soft" for="summary">{{ __('kb.summary') }}</label>
                <input id="summary" name="summary" value="{{ old('summary', $article->summary) }}" class="field mt-1.5">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-[12px] font-medium text-ink-soft" for="status">{{ __('kb.status') }}</label>
                    <select id="status" name="status" class="field mt-1.5">
                        @foreach (['published', 'draft'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $article->status) === $status)>{{ __('kb.status_'.$status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-ink-soft" for="locale">{{ __('kb.locale') }}</label>
                    <select id="locale" name="locale" class="field mt-1.5">
                        @foreach (['ar' => 'العربية', 'en' => 'English'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('locale', $article->locale) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[12px] font-medium text-ink-soft" for="body">{{ __('kb.title') }}</label>
                <textarea id="body" name="body" rows="18" class="field mt-1.5 font-mono text-[13px] leading-relaxed" required>{{ old('body', $article->body) }}</textarea>
                @error('body')<p class="mt-1 text-[12px] text-bad">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-between">
                <a href="{{ route('kb.show', $article) }}" class="btn-ghost btn text-[13px]">←</a>
                <button class="btn btn-primary">{{ __('kb.save') }}</button>
            </div>
        </form>
    </div>
@endsection
