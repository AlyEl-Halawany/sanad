<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\CannedReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CannedReplyController extends Controller
{
    public function index(): View
    {
        return view('settings.canned', [
            'replies' => CannedReply::query()->orderBy('title')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isSupervisor(), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'shortcut' => ['required', 'string', 'max:32', 'unique:canned_replies,shortcut'],
            'body_ar' => ['required', 'string', 'max:4000'],
            'body_en' => ['nullable', 'string', 'max:4000'],
        ]);

        CannedReply::create($validated + ['created_by' => $request->user()->id]);

        return back()->with('status', __('settings.saved'));
    }

    public function destroy(Request $request, CannedReply $cannedReply): RedirectResponse
    {
        abort_unless($request->user()->isSupervisor(), 403);

        $cannedReply->delete();

        return back()->with('status', __('settings.saved'));
    }
}
