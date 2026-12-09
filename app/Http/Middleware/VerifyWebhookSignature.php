<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HMAC-SHA256 over the raw request body with a timestamp tolerance, so a
 * captured payload cannot be replayed later and an unsigned caller cannot
 * inject conversations.
 */
class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('sanad.webhook.secret');
        $signature = (string) $request->header('X-Sanad-Signature', '');
        $timestamp = (string) $request->header('X-Sanad-Timestamp', '');

        if ($secret === '' || $signature === '' || $timestamp === '') {
            return response()->json(['message' => 'Missing signature.'], 401);
        }

        $tolerance = (int) config('sanad.webhook.tolerance_seconds');
        if (abs(now()->getTimestamp() - (int) $timestamp) > $tolerance) {
            return response()->json(['message' => 'Stale signature.'], 401);
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        return $next($request);
    }
}
