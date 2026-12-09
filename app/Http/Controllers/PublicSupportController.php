<?php

namespace App\Http\Controllers;

use App\Services\Channels\WebFormInboundProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The customer-facing form the SME puts on its own site. It is the same intake
 * path as the signed webhook, without the shared secret.
 */
class PublicSupportController extends Controller
{
    public function create(): View
    {
        return view('support.form');
    }

    public function store(Request $request, WebFormInboundProcessor $processor): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:32'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        if (empty($validated['email']) && empty($validated['phone'])) {
            return back()
                ->withInput()
                ->withErrors(['email' => __('support.contact_required')]);
        }

        $conversation = $processor->process($validated + ['locale' => app()->getLocale()]);

        return redirect()
            ->route('support.received')
            ->with('reference', $conversation->reference);
    }

    public function received(): View
    {
        return view('support.received');
    }
}
