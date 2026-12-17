<?php

use App\Domain\Members\Members;
use App\Domain\Messages\Credit;
use App\Domain\Messages\Messaging;
use App\Domain\Messages\MessagingException;
use App\Models\Message;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;

// SyncLytics SMS and WhatsApp credit (owner 2026-12-13: an option beside the church's own account): the licence
// server's check-in answer opens it, and messages go through the licence server, which charges the credit.

it('offers SyncLytics credit only once the licence server granted some, and sends SMS and WhatsApp through it', function () {
    [$church, $owner, $district, $lamashegu] = churchWithAssemblies(['server_url' => 'https://licence.test']);
    $ama = app(Members::class)->add($owner, $lamashegu, ['first_name' => 'Ama', 'last_name' => 'Mensah', 'phone' => '024 111 1111'], stage('member'));
    $save = fn () => app(Messaging::class)->saveSettings($owner, ['sms_provider' => 'synclytics', 'sms_sender' => 'GraceChapel', 'keys' => [], 'country_code' => '233',
        'audience_rule' => 'not_refused']);
    expect($this->actingAs($owner)->getJson('/api/message-settings')->assertOk()->json('providers'))->not->toHaveKey('synclytics');
    $save();
    expect(app(Messaging::class)->settings($church->id)->smsReady())->toBeFalse()
        ->and(fn () => app(Messaging::class)->saveWhatsApp($owner, ['via' => 'synclytics']))->toThrow(MessagingException::class, 'no SyncLytics message credit');

    Credit::remember(['token' => 'relay-token-1', 'sms' => 10, 'whatsapp' => 5, 'sender' => 'SyncLytics']);
    $this->actingAs($owner)->getJson('/api/message-settings')->assertOk()->assertJsonPath('providers.synclytics', 'SyncLytics credit')
        ->assertJsonPath('credit.sms', 10)->assertJsonMissing(['relay-token-1']);
    expect(app(Messaging::class)->settings($church->id)->smsReady())->toBeTrue();
    app(Messaging::class)->saveWhatsApp($owner, ['via' => 'synclytics']);
    expect(app(Messaging::class)->settings($church->id)->whatsappReady())->toBeTrue();

    Http::fake(['licence.test/api/license/messages/send' => fn (HttpRequest $r) => Http::response(['results' => array_map(fn ($m) => ['ok' => true, 'ref' => "syn-{$m['to']}", 'error' => null],
        $r['messages']), 'sms' => 9, 'whatsapp' => 4]),
        'licence.test/api/license/messages/balance' => Http::response(['sms' => 9, 'whatsapp' => 4])]);
    $sms = app(Messaging::class)->compose($owner, $lamashegu, ['channel' => 'sms', 'body' => 'Hello {first_name}', 'audience' => ['members' => [$ama->id]]]);
    $wa = app(Messaging::class)->compose($owner, $lamashegu, ['channel' => 'whatsapp', 'body' => 'Hello', 'audience' => ['members' => [$ama->id]]]);
    app(Messaging::class)->sendDue();
    expect($sms->fresh()->status)->toBe('sent')->and($sms->provider)->toBe('synclytics')->and($wa->fresh()->provider)->toBe('synclytics')
        ->and($sms->recipients()->value('provider_ref'))->toBe('syn-233241111111');
    Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/messages/send') && $r['channel'] === 'sms' && $r['sender'] === 'GraceChapel'
        && $r['token'] === 'relay-token-1' && $r['messages'] === [['to' => '233241111111', 'text' => 'Hello Ama']] && filled($r['license_id']) && filled($r['installation_id']));
    Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/messages/send') && $r['channel'] === 'whatsapp');
    expect(app(Messaging::class)->balance($owner))->toBe('9 SMS and 4 WhatsApp messages left with SyncLytics.');
});

it('stops a message when the SyncLytics credit runs out, and goes on once topped up', function () {
    [$church, $owner, $district, $lamashegu] = churchWithAssemblies(['server_url' => 'https://licence.test']);
    $ama = app(Members::class)->add($owner, $lamashegu, ['first_name' => 'Ama', 'last_name' => 'Mensah', 'phone' => '0241111111'], stage('member'));
    Credit::remember(['token' => 'relay-token-1', 'sms' => 0, 'whatsapp' => 0, 'sender' => 'SyncLytics']);
    app(Messaging::class)->saveSettings($owner, ['sms_provider' => 'synclytics', 'sms_sender' => 'GraceChapel', 'keys' => [], 'country_code' => '233', 'audience_rule' => 'not_refused']);
    Http::fake(['licence.test/*' => Http::sequence()->push(['message' => 'Not enough SyncLytics SMS credit: 1 needed, 0 left.'], 422)
        ->push(['results' => [['ok' => true, 'ref' => 'syn-1', 'error' => null]], 'sms' => 99, 'whatsapp' => 0])]);
    $m = app(Messaging::class)->compose($owner, $lamashegu, ['channel' => 'sms', 'body' => 'Hi', 'audience' => ['members' => [$ama->id]]]);
    app(Messaging::class)->sendDue();
    expect($m->fresh()->status)->toBe('failed')->and($m->fresh()->error)->toContain('Not enough SyncLytics SMS credit');
    app(Messaging::class)->retry($owner, $m->fresh());
    app(Messaging::class)->sendDue();
    expect($m->fresh()->status)->toBe('sent')->and(Message::query()->count())->toBe(1);
});
