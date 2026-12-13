<?php

namespace App\Domain\Messages\Gateways;

use App\Domain\Messages\MessagingException;
use App\Models\MessageSetting;

/** The church's SMS provider and WhatsApp account, from its message settings. */
class Gateways
{
    public function for(MessageSetting $settings): SmsGateway
    {
        if (! $settings->smsReady()) {
            throw new MessagingException('Set up an SMS provider first (Messages → Message settings).');
        }
        $c = $settings->credentials;

        return match ($settings->sms_provider) {
            'hubtel' => new Hubtel($c['client_id'], $c['client_secret']),
            'arkesel' => new Arkesel($c['api_key']),
            'mnotify' => new Mnotify($c['api_key']),
            'twilio' => new Twilio($c['account_sid'], $c['auth_token']),
        };
    }

    /** The church's own WhatsApp Business account. */
    public function whatsapp(MessageSetting $settings): SmsGateway
    {
        if (! $settings->whatsappReady()) {
            throw new MessagingException('Set up WhatsApp first (Messages → Message settings).');
        }
        $w = $settings->whatsapp;

        return new WhatsApp($w['phone_number_id'], $w['token'], $w['template'], $w['language'] ?: 'en');
    }
}
