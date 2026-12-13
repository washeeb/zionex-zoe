<?php

namespace App\Domain\Messages\Gateways;

use App\Domain\Messages\MessagingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * WhatsApp through the church's own WhatsApp Business account (Meta's WhatsApp Cloud API; owner 2026-12-13: free).
 *
 * A message the church starts must use a template Meta approved; Zoe sends the church's one template (for example
 * "zoe_message" with the body "{{1}}") with the whole message as its one value. WhatsApp does not allow new lines in a
 * template's value, so they become " · ". Meta bills the church for each conversation. What became of a message comes
 * back to Zoe as a delivery report (WhatsApp → Zoe), not by asking, so status() knows nothing.
 */
final class WhatsApp extends HttpGateway
{
    public const API = 'https://graph.facebook.com/v21.0';

    /** The longest message: a template's value holds up to 1,024 characters. */
    public const MAX = 1000;

    public function __construct(private readonly string $phoneNumberId, #[\SensitiveParameter] private readonly string $token,
        private readonly string $template, private readonly string $language) {}

    protected function name(): string
    {
        return 'WhatsApp';
    }

    public function send(string $sender, array $batch): array
    {
        $out = [];
        foreach ($batch as $i => $one) {
            try {
                $r = $this->call(fn ($http) => $http->withToken($this->token)->post(self::API.'/'.rawurlencode($this->phoneNumberId).'/messages', [
                    'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $one['to'], 'type' => 'template',
                    'template' => ['name' => $this->template, 'language' => ['code' => $this->language],
                        'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => self::value($one['text'])]]]]],
                ]));
                $out[$i] = ['ok' => true, 'ref' => (string) $r->json('messages.0.id'), 'error' => null];
            } catch (BadNumber $e) {
                $out[$i] = ['ok' => false, 'ref' => null, 'error' => mb_substr($e->getMessage(), 0, 250)];
            }
        }

        return $out;
    }

    /** A template value: no new lines or tabs, no more than four spaces in a row. */
    public static function value(string $text): string
    {
        $text = preg_replace('/\s*\R+\s*/u', ' · ', trim($text));
        $text = preg_replace('/[\t ]{4,}/u', '   ', str_replace("\t", ' ', (string) $text));

        return mb_substr((string) $text, 0, 1024);
    }

    /**
     * Meta answers 400 for one bad number and for a wrong template alike; a wrong token, template or phone number ID
     * stops the whole message, a number WhatsApp cannot reach fails alone.
     */
    protected function call(callable $request): Response
    {
        try {
            $response = $request($this->http());
        } catch (ConnectionException) {
            throw new MessagingException('WhatsApp could not be reached. Check the server\'s internet connection and try again.');
        }
        if ($response->successful()) {
            return $response;
        }
        $code = (int) $response->json('error.code');
        $said = mb_substr((string) ($response->json('error.error_data.details') ?: $response->json('error.message') ?: 'no reason given'), 0, 200);
        throw match (true) {
            $code === 190 || in_array($response->status(), [401, 403], true) => new MessagingException("WhatsApp did not accept the access token in Message settings: {$said}"),
            in_array($code, [132000, 132001, 132005, 132007, 132012, 132015, 132016], true) => new MessagingException("WhatsApp refused the message template: {$said}. Check its name, language and that Meta approved it."),
            $code === 131042 => new MessagingException("WhatsApp refused to send: there is a problem with the business account's payment method ({$said})."),
            in_array($code, [100, 33], true) && str_contains(strtolower($said), 'phone') => new MessagingException("WhatsApp does not know the phone number ID in Message settings: {$said}"),
            in_array($code, [130429, 131048, 131056, 80007], true) => new MessagingException("WhatsApp is limiting how fast this number sends: {$said}. The rest go on the next run."),
            default => new BadNumber("WhatsApp: {$said}".($code ? " ({$code})" : '')),
        };
    }

    public function status(array $items): array
    {
        return array_map(fn () => ['state' => null, 'error' => null], $items);
    }

    public function balance(): ?string
    {
        return null;
    }
}
