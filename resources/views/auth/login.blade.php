@extends('layouts.guest')

@section('title', __('auth.sign_in_title'))

@section('content')
    <div class="grid gap-12 md:grid-cols-[1fr_380px] md:items-center">
        <div>
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-[9px] bg-ink text-lg font-semibold leading-none text-surface">{{ mb_substr(__('app.wordmark'), 0, 1) }}</span>
                <div class="leading-none">
                    <p class="text-xl font-semibold tracking-tight">{{ __('app.wordmark') }}</p>
                    <p class="mt-1.5 font-mono text-[10px] uppercase tracking-[0.18em] text-ink-faint">{{ __('app.tagline') }}</p>
                </div>
            </div>
            <h1 class="mt-10 max-w-md text-3xl font-semibold leading-snug tracking-tight">{{ __('auth.sign_in_title') }}</h1>
            <p class="mt-3 max-w-md text-[15px] leading-relaxed text-ink-soft">{{ __('auth.sign_in_subtitle') }}</p>
            <p class="mt-10 font-mono text-[11px] uppercase tracking-[0.14em] text-ink-faint">Cairo · Sun–Thu · 09:00–17:00</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="rounded-lg border border-line bg-surface p-7 shadow-[0_1px_0_rgba(36,31,26,0.04)]">
            @csrf
            <label class="block text-[12px] font-medium text-ink-soft" for="email">{{ __('auth.email') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="field mt-1.5" dir="ltr">

            <label class="mt-5 block text-[12px] font-medium text-ink-soft" for="password">{{ __('auth.password_field') }}</label>
            <input id="password" name="password" type="password" required class="field mt-1.5" dir="ltr">

            <label class="mt-5 flex items-center gap-2 text-[13px] text-ink-soft">
                <input type="checkbox" name="remember" class="h-3.5 w-3.5 rounded border-line-strong">
                {{ __('auth.remember') }}
            </label>

            @error('email')
                <p class="mt-4 rounded-md bg-bad-soft px-3 py-2 text-[13px] text-bad">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn btn-primary mt-6 w-full py-2.5">{{ __('auth.sign_in') }}</button>
        </form>
    </div>
@endsection
