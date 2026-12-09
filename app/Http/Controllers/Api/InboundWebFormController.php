<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Channels\WebFormInboundProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InboundWebFormController extends Controller
{
    public function __invoke(Request $request, WebFormInboundProcessor $processor): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:32'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'locale' => ['nullable', 'in:ar,en'],
        ]);

        $validated['subject'] = (string) ($validated['subject'] ?? '');

        $conversation = $processor->process($validated);

        return response()->json([
            'conversation_id' => $conversation->id,
            'reference' => $conversation->reference,
        ], 202);
    }
}
