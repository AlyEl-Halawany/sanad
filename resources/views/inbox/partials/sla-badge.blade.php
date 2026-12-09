@php($state = $conversation->slaState())
@if ($state !== 'none')
    @if (! empty($compact))
        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $state === 'breached' ? 'bg-bad' : ($state === 'at_risk' ? 'bg-warn' : 'bg-ok/70') }}" title="{{ __('inbox.sla') }} · {{ __('inbox.sla_'.$state) }}"></span>
    @else
        <span class="chip {{ $state === 'breached' ? 'border-bad bg-bad-soft text-bad' : ($state === 'at_risk' ? 'border-warn bg-warn-soft text-warn' : 'border-ok/40 text-ok') }}">
            {{ __('inbox.sla') }} · {{ __('inbox.sla_'.$state) }}
        </span>
    @endif
@endif
