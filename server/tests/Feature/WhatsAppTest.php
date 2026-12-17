<?php

use App\Domain\Members\Members;
use App\Domain\Messages\Gateways\WhatsApp;
use App\Domain\Messages\Messaging;
use App\Domain\Messages\MessagingException;
use App\Models\Message;
use App\Models\MessageOptOut;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

// WhatsApp through the church's own WhatsApp Business account (owner 2026-12-13: free): settings, sending with the
// church's template, delivery reports and STOP replies by Meta's webhook.

function whatsappSettings($owner, array $more = []): void
{
    app(Messaging::class)->saveWhatsApp($owner, ['phone_number_id' => '109876543210', 'token' => 'EAAG-secret-token-4321', 'template' => 'zoe_message',
        'language' => 'en', 'app_secret' => 'app-secret-9876'] + $more);
}

function signedReport(array $payload, string $secret = 'app-secret-9876'): array
{
    $raw = json_encode($payload);

    return [$raw, ['X-Hub-Signature-256' => 'sha256='.hash_hmac('sha256', $raw, $secret), 'Content-Type' => 'application/json']];
}

it('keeps the WhatsApp keys secret, checks them, and tests with the church template', function () {
    [$church, $owner] = withOwner();
    expect(fn () => app(Messaging::class)->saveWhatsApp($owner, ['phone_number_id' => '0244111111x', 'token' => 't', 'template' => 'zoe_message']))
        ->toThrow(MessagingException::class, 'phone number ID')
        ->and(fn () => app(Messaging::class)->saveWhatsApp($owner, ['phone_number_id' => '109876543210', 'token' => 't', 'template' => 'Zoe Message']))
        ->toThrow(MessagingException::class, 'template name');
    whatsappSettings($owner);
    $row = $this->actingAs($owner)->getJson('/api/message-settings')->assertOk()->assertJsonPath('whatsapp.ready', true)
        ->assertJsonPath('whatsapp.fields.phone_number_id.value', '109876543210')->assertJsonPath('whatsapp.fields.token.saved', '…4321')
        ->assertJsonPath('whatsapp.reports', true)->assertJsonMissing(['EAAG-secret-token-4321'])->assertJsonMissing(['app-secret-9876'])->json('whatsapp');
    expect($row['webhook_url'])->toEndWith('/hooks/whatsapp')->and($row['verify_token'])->toHaveLength(32)
        ->and(DB::table('message_settings')->value('whatsapp'))->not->toContain('EAAG')
        ->and(DB::table('audit_events')->where('action', 'message_settings.changed')->pluck('changes')->implode(' '))->not->toContain('EAAG')->not->toContain('app-secret');
    // Saved again without the secrets: kept; the verify token stays the same.
    app(Messaging::class)->saveWhatsApp($owner, ['phone_number_id' => '109876543210', 'template' => 'zoe_message', 'language' => 'en_US']);
    $s = app(Messaging::class)->settings($church->id);
    expect($s->whatsapp['token'])->toBe('EAAG-secret-token-4321')->and($s->whatsapp['verify_token'])->toBe($row['verify_token']);

    Http::fake(['graph.facebook.com/*' => Http::sequence()->push(['messaging_product' => 'whatsapp', 'messages' => [['id' => 'wamid.T1']]])
        ->push(['error' => ['code' => 190, 'message' => 'Error validating access token']], 401)]);
    expect(app(Messaging::class)->testWhatsApp($owner, '024 123 4567'))->toContain('WhatsApp took the message');
    Http::assertSent(fn (HttpRequest $r) => $r->url() === 'https://graph.facebook.com/v21.0/109876543210/messages' && $r->hasHeader('Authorization', 'Bearer EAAG-secret-token-4321')
        && $r['to'] === '233241234567' && $r['type'] === 'template' && $r['template']['name'] === 'zoe_message' && $r['template']['language']['code'] === 'en_US'
        && str_starts_with($r['template']['components'][0]['parameters'][0]['text'], 'Test from'));

    expect(fn () => app(Messaging::class)->testWhatsApp($owner, '0241234567'))->toThrow(MessagingException::class, 'did not accept the access token');

    app(Messaging::class)->saveWhatsApp($owner, ['off' => true]);
    expect(app(Messaging::class)->settings($church->id)->whatsappReady())->toBeFalse();
});

it('sends a WhatsApp message, one line per value, and takes delivery reports and STOP replies only when signed', function () {
    [$church, $owner, $district, $lamashegu] = churchWithAssemblies();
    $members = app(Members::class);
    $ama = $members->add($owner, $lamashegu, ['first_name' => 'Ama', 'last_name' => 'Mensah', 'phone' => '024 111 1111'], stage('member'));
    $kofi = $members->add($owner, $lamashegu, ['first_name' => 'Kofi', 'last_name' => 'Owusu', 'phone' => '0242222222'], stage('member'));
    expect(fn () => app(Messaging::class)->compose($owner, $lamashegu, ['channel' => 'whatsapp', 'body' => 'Hi']))->toThrow(MessagingException::class, 'Set up WhatsApp');
    whatsappSettings($owner);
    expect(fn () => app(Messaging::class)->compose($owner, $lamashegu, ['channel' => 'whatsapp', 'body' => str_repeat('a', WhatsApp::MAX + 1)]))
        ->toThrow(MessagingException::class, 'at most');
    app(Messaging::class)->stop($owner, 'whatsapp', '0242222222', 'Asked');

    $n = 0;
    Http::fake(['graph.facebook.com/*' => function (HttpRequest $r) use (&$n) {
        $n++;

        return Http::response(['messages' => [['id' => "wamid.{$r['to']}"]]]);
    }]);
    $id = $this->actingAs($owner)->postJson('/api/messages', ['unit_id' => $lamashegu->id, 'channel' => 'whatsapp', 'body' => "Hello {first_name},\n\nservice is at 9."])
        ->assertCreated()->json('id');
    $m = Message::query()->findOrFail($id);
    expect($m->status)->toBe('sent')->and($m->provider)->toBe('whatsapp')->and($n)->toBe(1)
        ->and($m->recipients()->where('status', 'skipped')->value('skip_reason'))->toBe('opted_out');
    Http::assertSent(fn (HttpRequest $r) => $r['template']['components'][0]['parameters'][0]['text'] === 'Hello Ama, · service is at 9.');

    // Meta's address check: only this server's verify token.
    $token = app(Messaging::class)->settings($church->id)->whatsapp['verify_token'];
    $this->get('/hooks/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=123')->assertForbidden();
    expect($this->get("/hooks/whatsapp?hub.mode=subscribe&hub.verify_token={$token}&hub.challenge=123")->assertOk()->getContent())->toBe('123');

    $payload = ['object' => 'whatsapp_business_account', 'entry' => [['changes' => [['field' => 'messages', 'value' => [
        'metadata' => ['phone_number_id' => '109876543210'],
        'statuses' => [['id' => 'wamid.233241111111', 'status' => 'read']],
        'messages' => [['from' => '233241111111', 'type' => 'text', 'text' => ['body' => ' stop ']]],
    ]]]]]];
    [$raw, $headers] = signedReport($payload, 'not-the-secret');
    $this->call('POST', '/hooks/whatsapp', [], [], [], $this->transformHeadersToServerVars($headers), $raw)->assertForbidden();
    expect($m->recipients()->where('status', 'delivered')->count())->toBe(0);

    [$raw, $headers] = signedReport($payload);
    $this->call('POST', '/hooks/whatsapp', [], [], [], $this->transformHeadersToServerVars($headers), $raw)->assertOk();
    expect($m->recipients()->where('status', 'delivered')->count())->toBe(1)
        ->and(MessageOptOut::query()->where('channel', 'whatsapp')->where('address', '233241111111')->value('how'))->toBe('reply')
        ->and(MessageOptOut::query()->where('address', '233241111111')->value('member_id'))->toBe($ama->id);
    // The same report twice changes nothing more.
    $this->call('POST', '/hooks/whatsapp', [], [], [], $this->transformHeadersToServerVars($headers), $raw)->assertOk();
    expect(MessageOptOut::query()->where('channel', 'whatsapp')->count())->toBe(2);

    // Both are on the stop list now (Kofi by hand, Ama by her reply): a new message to them is refused.
    expect(fn () => app(Messaging::class)->compose($owner, $lamashegu, ['channel' => 'whatsapp', 'body' => 'Again', 'audience' => ['members' => [$kofi->id, $ama->id]]]))
        ->toThrow(MessagingException::class, 'Nobody on this list');
});

it('stops a WhatsApp message whose template Meta refused, and fails only the numbers WhatsApp cannot reach', function () {
    [$church, $owner, $district, $lamashegu] = churchWithAssemblies();
    $members = app(Members::class);
    $ama = $members->add($owner, $lamashegu, ['first_name' => 'Ama', 'last_name' => 'Mensah', 'phone' => '0241111111'], stage('member'));
    $kofi = $members->add($owner, $lamashegu, ['first_name' => 'Kofi', 'last_name' => 'Owusu', 'phone' => '0242222222'], stage('member'));
    whatsappSettings($owner);
    $templateFixed = false;
    Http::fake(['graph.facebook.com/*' => function (HttpRequest $r) use (&$templateFixed) {
        return match (true) {
            ! $templateFixed => Http::response(['error' => ['code' => 132001, 'message' => 'Template name does not exist in the translation']], 400),
            $r['to'] === '233241111111' => Http::response(['error' => ['code' => 131026, 'message' => 'Message undeliverable', 'error_data' => ['details' => 'Receiver is not a WhatsApp user']]], 400),
            default => Http::response(['messages' => [['id' => 'wamid.k']]]),
        };
    }]);
    $m = app(Messaging::class)->compose($owner, $lamashegu, ['channel' => 'whatsapp', 'body' => 'Hi']);
    app(Messaging::class)->sendDue();
    expect($m->fresh()->status)->toBe('failed')->and($m->fresh()->error)->toContain('refused the message template');

    $templateFixed = true;
    app(Messaging::class)->retry($owner, $m->fresh());
    app(Messaging::class)->sendDue();
    expect($m->fresh()->status)->toBe('sent')
        ->and($m->recipients()->where('member_id', $ama->id)->value('error'))->toContain('Receiver is not a WhatsApp user')
        ->and($m->recipients()->where('member_id', $kofi->id)->value('status'))->toBe('sent');
});
