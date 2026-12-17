<?php

namespace App\Models;

use App\Domain\Messages\Credit;
use App\Domain\Messages\Messaging;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * How the church sends messages: its WhatsApp Business account (encrypted like the SMS keys), its SMS provider, sender name and the provider's keys (encrypted; never shown back,
 * never in the audit trail or the outbox), the country code for local numbers, and who gets messages.
 */
class MessageSetting extends Model
{
    use HasUuids;

    public const PROVIDERS = ['hubtel' => 'Hubtel', 'arkesel' => 'Arkesel', 'mnotify' => 'mNotify (BMS)', 'twilio' => 'Twilio', 'synclytics' => 'SyncLytics credit'];

    /** The keys each provider needs, with their labels. */
    public const KEYS = [
        'hubtel' => ['client_id' => 'Client ID', 'client_secret' => 'Client secret'],
        'arkesel' => ['api_key' => 'API key'],
        'mnotify' => ['api_key' => 'API key'],
        'twilio' => ['account_sid' => 'Account SID', 'auth_token' => 'Auth token'],
        'synclytics' => [], // paid from the church's SyncLytics credit: no keys of its own
    ];

    /** What WhatsApp needs from the church's WhatsApp Business account (Meta), with their labels; true = a secret. */
    public const WHATSAPP_KEYS = [
        'phone_number_id' => ['Phone number ID', false], 'token' => ['Access token (permanent, from a system user)', true],
        'template' => ['Message template name', false], 'language' => ['Template language code, e.g. en or en_US', false],
        'app_secret' => ['App secret (for delivery reports)', true],
    ];

    public const AUDIENCE_RULES = [
        'not_refused' => 'Everyone who has not said no',
        'agreed' => 'Only those who agreed to messages',
    ];

    protected $guarded = ['id', 'version'];

    protected $hidden = ['credentials', 'whatsapp'];

    protected $attributes = ['version' => 1, 'country_code' => '233', 'audience_rule' => 'not_refused'];

    protected function casts(): array
    {
        return ['credentials' => 'encrypted:array', 'whatsapp' => 'encrypted:array'];
    }

    public function auditRedacted(): array
    {
        return ['credentials', 'whatsapp'];
    }

    public function smsReady(): bool
    {
        $keys = self::KEYS[$this->sms_provider] ?? null;

        if ($this->sms_provider === 'synclytics') {
            return (bool) $this->sms_sender && Credit::available();
        }

        return $keys !== null && $this->sms_sender && collect($keys)->keys()->every(fn ($k) => filled($this->credentials[$k] ?? null));
    }

    public function whatsappReady(): bool
    {
        $w = (array) $this->whatsapp;
        if ($this->whatsappVia() === 'synclytics') {
            return Credit::available();
        }

        return filled($w['phone_number_id'] ?? null) && filled($w['token'] ?? null) && filled($w['template'] ?? null);
    }

    /** Whether a channel can send now. */
    /** WhatsApp through the church's own account ("own") or SyncLytics' number on SyncLytics credit. */
    public function whatsappVia(): string
    {
        return ($this->whatsapp['via'] ?? null) === 'synclytics' ? 'synclytics' : 'own';
    }

    public function ready(string $channel): bool
    {
        return match ($channel) {
            'sms' => $this->smsReady(),
            'whatsapp' => $this->whatsappReady(),
            'email' => Messaging::emailReady(),
            default => false,
        };
    }
}
