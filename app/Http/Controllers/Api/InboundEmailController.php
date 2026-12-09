<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Channels\EmailInboundProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InboundEmailController extends Controller
{
    public function __invoke(Request $request, EmailInboundProcessor $processor): JsonResponse
    {
        $validated = $request->validate([
            'message_id' => ['required', 'string', 'max:255'],
            'from_email' => ['required', 'email'],
            'from_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'message_id_header' => ['nullable', 'string', 'max:255'],
            'in_reply_to' => ['nullable', 'string', 'max:255'],
            'references' => ['nullable', 'string'],
            'locale' => ['nullable', 'in:ar,en'],
            'received_at' => ['nullable', 'date'],
            'attachments' => ['nullable', 'array'],
            'attachments.*.filename' => ['required_with:attachments', 'string', 'max:255'],
            'attachments.*.mime_type' => ['nullable', 'string', 'max:128'],
            'attachments.*.byte_size' => ['nullable', 'integer', 'min:0'],
        ]);

        $conversation = $processor->process($validated);

        return response()->json([
            'conversation_id' => $conversation->id,
            'reference' => $conversation->reference,
        ], 202);
    }
}
