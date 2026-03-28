<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next)
    {
        $signature = $request->header('X-Hub-Signature-256');

        // Allow GET requests through (webhook verification handshake)
        if ($request->isMethod('get')) {
            return $next($request);
        }

        $appSecret = config('whatsapp.app_secret');

        // If no app_secret configured, skip verification (dev mode)
        if (empty($appSecret)) {
            return $next($request);
        }

        if (!$signature) {
            return response('Missing signature', 401);
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);

        if (!hash_equals($expectedSignature, $signature)) {
            return response('Invalid signature', 403);
        }

        return $next($request);
    }
}
