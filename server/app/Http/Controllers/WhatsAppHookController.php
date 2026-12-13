<?php

namespace App\Http\Controllers;

use App\Domain\Messages\Messaging;
use App\Models\MessageSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Where WhatsApp (Meta) sends its reports: what became of each message, and replies such as STOP. Set up once in
 * Meta's app (Webhooks → WhatsApp Business Account → messages) with this address and the verify token Zoe shows in
 * Message settings. Every report is signed with the church's app secret; one that is not is refused. The server must
 * be reachable from the internet (a domain with https) for reports to arrive; without them messages show as sent.
 */
final class WhatsAppHookController
{
    /** Meta checks the address once: it sends the verify token and expects its challenge back. */
    public function verify(Request $request): Response
    {
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $ok = $request->query('hub_mode', $request->query('hub.mode')) === 'subscribe' && $token !== ''
            && MessageSetting::query()->whereNotNull('whatsapp')->get()->contains(fn (MessageSetting $s) => hash_equals((string) ($s->whatsapp['verify_token'] ?? ''), $token));

        return $ok ? response((string) $request->query('hub_challenge', $request->query('hub.challenge', '')), 200, ['Content-Type' => 'text/plain'])
            : response('Not this server\'s verify token.', 403);
    }

    public function report(Request $request, Messaging $messaging): JsonResponse
    {
        $sig = (string) $request->header('X-Hub-Signature-256', '');
        $raw = $request->getContent();
        foreach (MessageSetting::query()->whereNotNull('whatsapp')->get() as $s) {
            $secret = (string) ($s->whatsapp['app_secret'] ?? '');
            if ($secret !== '' && hash_equals('sha256='.hash_hmac('sha256', $raw, $secret), $sig)) {
                $messaging->whatsappReport($s, (array) json_decode($raw, true));

                return response()->json(['ok' => true]);
            }
        }

        return response()->json(['ok' => false], 403);
    }
}
