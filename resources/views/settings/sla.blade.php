@extends('layouts.app')

@section('title', __('settings.sla_title'))

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="flex items-center gap-3">
            <a href="{{ route('settings.sla') }}" class="nav-link" aria-current="page">{{ __('settings.sla_title') }}</a>
            <a href="{{ route('settings.canned') }}" class="nav-link">{{ __('settings.canned_title') }}</a>
        </div>

        <h1 class="mt-6 text-2xl font-semibold tracking-tight">{{ __('settings.sla_title') }}</h1>
        <p class="mt-1 text-[14px] text-ink-soft">{{ __('settings.sla_subtitle') }}</p>

        <div class="mt-6 space-y-3">
            @foreach ($policies as $policy)
                <form method="POST" action="{{ route('settings.sla.update', $policy) }}" class="rounded-lg border border-line bg-surface p-5">
                    @csrf
                    @method('PUT')
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[15px] font-medium">{{ $policy->name }}</p>
                            <p class="mt-0.5 text-[12px] text-ink-faint">{{ $policy->description }}</p>
                        </div>
                        @if ($policy->is_default)
                            <span class="chip">{{ __('settings.default') }}</span>
                        @endif
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-4">
                        <div>
                            <label class="block text-[11px] font-medium text-ink-soft">{{ __('settings.first_response_minutes') }}</label>
                            <input name="first_response_minutes" type="number" min="5" value="{{ $policy->first_response_minutes }}" class="field mt-1 py-1.5 text-[13px]" dir="ltr">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-ink-soft">{{ __('settings.resolution_minutes') }}</label>
                            <input name="resolution_minutes" type="number" min="15" value="{{ $policy->resolution_minutes }}" class="field mt-1 py-1.5 text-[13px]" dir="ltr">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-ink-soft">{{ __('settings.grace') }}</label>
                            <input name="escalation_grace_minutes" type="number" min="0" value="{{ $policy->escalation_grace_minutes }}" class="field mt-1 py-1.5 text-[13px]" dir="ltr">
                        </div>
                        <div class="flex items-end gap-2">
                            <label class="flex items-center gap-2 text-[12px] text-ink-soft">
                                <input type="checkbox" name="business_hours_only" value="1" @checked($policy->business_hours_only) class="h-3.5 w-3.5 rounded border-line-strong">
                                {{ __('settings.business_hours') }}
                            </label>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-end">
                        <button class="btn btn-primary text-[13px]">{{ __('settings.save') }}</button>
                    </div>
                </form>
            @endforeach
        </div>
    </div>
@endsection
