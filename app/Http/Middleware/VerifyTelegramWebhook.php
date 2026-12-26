<?php

namespace App\Http\Middleware;

use App\Models\TelegramBot;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTelegramWebhook
{
    // Telegram repeats a rejected update later, so nothing is lost while a webhook is being set again.
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/telegram/*')) {
            $secret = TelegramBot::webhookSecret($request->segment(3));

            abort_unless(hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);
        }

        return $next($request);
    }
}
