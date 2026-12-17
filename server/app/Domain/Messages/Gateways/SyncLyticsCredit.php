<?php

namespace App\Domain\Messages\Gateways;

use Illuminate\Http\Client\Response;

/**
 * SMS or WhatsApp through SyncLytics' accounts, paid from the church's SyncLytics credit (the licence server relays
 * and charges). SMS goes with the church's sender name once SyncLytics' provider approved it; WhatsApp comes from
 * SyncLytics' number with the church's name before the message. No delivery reports come back this way.
 */
final class SyncLyticsCredit extends HttpGateway
{
    private const BATCH = 100; // the licence server's limit

    public function __construct(private readonly string $channel, private readonly string $server, private readonly string $licenseId,
        private readonly string $installationId, private readonly string $token) {}

    protected function name(): string
    {
        return 'SyncLytics';
    }

    public function send(string $sender, array $batch): array
    {
        $results = [];
        foreach (array_chunk($batch, self::BATCH) as $chunk) {
            $res = $this->relay('send', ['channel' => $this->channel, 'sender' => $sender !== '' ? mb_substr($sender, 0, 11) : null, 'messages' => $chunk]);
            $answers = (array) $res->json('results');
            foreach (array_keys($chunk) as $i) {
                $a = (array) ($answers[$i] ?? []);
                $results[] = ['ok' => (bool) ($a['ok'] ?? false), 'ref' => isset($a['ref']) ? (string) $a['ref'] : null,
                    'error' => ($a['ok'] ?? false) ? null : 'SyncLytics: '.mb_substr((string) ($a['error'] ?? 'not sent'), 0, 200)];
            }
        }

        return $results;
    }

    public function status(array $items): array
    {
        return array_map(fn () => ['state' => null, 'error' => null], $items);
    }

    public function balance(): ?string
    {
        $b = $this->relay('balance', [])->json();

        return ((int) ($b['sms'] ?? 0)).' SMS and '.((int) ($b['whatsapp'] ?? 0)).' WhatsApp messages left with SyncLytics.';
    }

    /** The licence server says in plain words why it refused (no credit left, licence stopped): that stops the message. */
    private function relay(string $what, array $body): Response
    {
        return $this->call(fn ($http) => $http->post(rtrim($this->server, '/')."/api/license/messages/{$what}",
            $body + ['license_id' => $this->licenseId, 'installation_id' => $this->installationId, 'token' => $this->token]));
    }
}
