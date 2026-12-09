@extends('layouts.guest')

@section('title', __('support.received_title'))

@section('content')
    <div class="mx-auto max-w-lg text-center">
        <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-ok-soft text-ok">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m4 10.5 4 4 8-9"/></svg>
        </span>
        <h1 class="mt-6 text-2xl font-semibold tracking-tight">{{ __('support.received_title') }}</h1>
        <p class="mt-2 text-[14px] leading-relaxed text-ink-soft">
            {{ __('support.received_body', ['reference' => session('reference', '—')]) }}
        </p>
        <a href="{{ route('support.create') }}" class="btn mt-8">{{ __('support.back') }}</a>
    </div>
@endsection
