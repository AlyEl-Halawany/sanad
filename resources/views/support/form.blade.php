@extends('layouts.guest')

@section('title', __('support.title'))

@section('content')
    <div class="grid gap-12 md:grid-cols-[1fr_420px] md:items-start">
        <div>
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-[9px] bg-ink text-lg font-semibold leading-none text-surface">{{ mb_substr(__('app.wordmark'), 0, 1) }}</span>
                <div class="leading-none">
                    <p class="text-xl font-semibold tracking-tight">{{ __('app.wordmark') }}</p>
                    <p class="mt-1.5 font-mono text-[10px] uppercase tracking-[0.18em] text-ink-faint">{{ __('app.tagline') }}</p>
                </div>
            </div>
            <h1 class="mt-10 max-w-md text-3xl font-semibold leading-snug tracking-tight">{{ __('support.title') }}</h1>
            <p class="mt-3 max-w-md text-[15px] leading-relaxed text-ink-soft">{{ __('support.intro') }}</p>
            <p class="mt-8 font-mono text-[11px] uppercase tracking-[0.14em] text-ink-faint">Cairo · Sun–Thu · 09:00–17:00</p>
            <a href="{{ route('login') }}" class="mt-2 inline-block text-[12px] text-ink-faint underline decoration-line-strong underline-offset-4">{{ __('support.login_link') }}</a>
        </div>

        <form method="POST" action="{{ route('support.store') }}" class="rounded-lg border border-line bg-surface p-7">
            @csrf
            <label class="block text-[12px] font-medium text-ink-soft">{{ __('support.name') }}</label>
            <input name="name" value="{{ old('name') }}" class="field mt-1.5" required>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="block text-[12px] font-medium text-ink-soft">{{ __('support.email') }}</label>
                    <input name="email" type="email" value="{{ old('email') }}" class="field mt-1.5" dir="ltr">
                </div>
                <div>
                    <label class="block text-[12px] font-medium text-ink-soft">{{ __('support.phone') }}</label>
                    <input name="phone" value="{{ old('phone') }}" class="field mt-1.5" dir="ltr">
                </div>
            </div>
            @error('email')<p class="mt-2 text-[12px] text-bad">{{ $message }}</p>@enderror

            <label class="mt-4 block text-[12px] font-medium text-ink-soft">{{ __('support.subject') }}</label>
            <input name="subject" value="{{ old('subject') }}" class="field mt-1.5">

            <label class="mt-4 block text-[12px] font-medium text-ink-soft">{{ __('support.message') }}</label>
            <textarea name="message" rows="6" class="field mt-1.5" required>{{ old('message') }}</textarea>
            @error('message')<p class="mt-2 text-[12px] text-bad">{{ $message }}</p>@enderror

            <button class="btn btn-primary mt-6 w-full py-2.5">{{ __('support.send') }}</button>
        </form>
    </div>
@endsection
