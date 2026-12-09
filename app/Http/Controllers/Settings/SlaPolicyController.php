<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\SlaPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SlaPolicyController extends Controller
{
    public function index(): View
    {
        return view('settings.sla', [
            'policies' => SlaPolicy::query()->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, SlaPolicy $policy): RedirectResponse
    {
        abort_unless($request->user()->isSupervisor(), 403);

        $validated = $request->validate([
            'first_response_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'resolution_minutes' => ['required', 'integer', 'min:15', 'max:20160'],
            'escalation_grace_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'business_hours_only' => ['nullable', 'boolean'],
        ]);

        $policy->fill($validated);
        $policy->business_hours_only = $request->boolean('business_hours_only');
        $policy->save();

        return back()->with('status', __('settings.saved'));
    }
}
