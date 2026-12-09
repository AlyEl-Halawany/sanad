<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.name')) · {{ __('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans+Arabic:wght@300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink">
    <header class="sticky top-0 z-30 flex h-14 items-center gap-7 border-b border-line bg-surface/95 px-5 backdrop-blur">
        <a href="{{ route('inbox.index') }}" class="flex items-center gap-2.5">
            <span class="grid h-8 w-8 place-items-center rounded-[7px] bg-ink text-[15px] font-semibold leading-none text-surface">{{ mb_substr(__('app.wordmark'), 0, 1) }}</span>
            <span class="flex flex-col leading-none">
                <span class="text-[15px] font-semibold tracking-tight">{{ __('app.wordmark') }}</span>
                <span class="mt-1 font-mono text-[9px] uppercase tracking-[0.16em] text-ink-faint">{{ __('app.tagline') }}</span>
            </span>
        </a>

        <nav class="flex items-center gap-5">
            <a href="{{ route('inbox.index') }}" class="nav-link" @if (request()->routeIs('inbox.*')) aria-current="page" @endif>{{ __('app.nav.inbox') }}</a>
            <a href="{{ route('kb.index') }}" class="nav-link" @if (request()->routeIs('kb.*')) aria-current="page" @endif>{{ __('app.nav.knowledge') }}</a>
            <a href="{{ route('reports.index') }}" class="nav-link" @if (request()->routeIs('reports.*')) aria-current="page" @endif>{{ __('app.nav.reports') }}</a>
            @if (auth()->user()?->isSupervisor())
                <a href="{{ route('settings.sla') }}" class="nav-link" @if (request()->routeIs('settings.*')) aria-current="page" @endif>{{ __('app.nav.settings') }}</a>
            @endif
        </nav>

        <div class="ms-auto flex items-center gap-3">
            <form method="POST" action="{{ route('locale.update') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() === 'ar' ? 'en' : 'ar' }}">
                <button type="submit" class="btn-ghost btn font-mono text-[11px] uppercase tracking-widest">{{ __('app.language') }}</button>
            </form>

            <div class="flex items-center gap-2 border-s border-line ps-3">
                <span class="grid h-7 w-7 place-items-center rounded-full text-[11px] font-medium text-surface" style="background-color: {{ auth()->user()->avatar_color }}">{{ auth()->user()->initials() }}</span>
                <span class="hidden text-[13px] text-ink-soft sm:block">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-ghost btn px-2 text-[12px]">{{ __('app.logout') }}</button>
                </form>
            </div>
        </div>
    </header>

    @if (session('status'))
        <div class="border-b border-line bg-ok-soft px-5 py-2 text-[13px] text-ok">{{ session('status') }}</div>
    @endif

    <main class="@yield('main_class', 'px-5 py-6')">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
