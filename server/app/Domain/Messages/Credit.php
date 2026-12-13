<?php

namespace App\Domain\Messages;

use App\Domain\Licensing\Licence;
use App\Domain\Messages\Gateways\SyncLyticsCredit;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * SyncLytics SMS and WhatsApp credit (owner 2026-12-13: an option beside the church's own provider account). The
 * licence server's signed check-in answer says whether this copy has credit, with the relay token, what was left and
 * the SMS sender name SyncLytics' provider approved for the church. Kept here (the token encrypted) until the next
 * check-in; messages then go through the licence server, which charges the credit.
 */
final class Credit
{
    public const KEY = 'synclytics_credit';

    /** From the check-in answer: kept when it carries credit, forgotten when it does not. */
    public static function remember(mixed $grant): void
    {
        if (! is_array($grant) || ! is_string($grant['token'] ?? null) || $grant['token'] === '') {
            DB::table('system_meta')->where('key', self::KEY)->delete();

            return;
        }
        $keep = ['token' => Crypt::encryptString($grant['token']), 'sms' => (int) ($grant['sms'] ?? 0), 'whatsapp' => (int) ($grant['whatsapp'] ?? 0),
            'sender' => is_string($grant['sender'] ?? null) ? mb_substr($grant['sender'], 0, 11) : null, 'at' => now()->toIso8601String()];
        DB::table('system_meta')->updateOrInsert(['key' => self::KEY], ['value' => json_encode($keep), 'updated_at' => now()]);
    }

    /** What the last check-in said (without the token), or null when this copy has no SyncLytics credit. @return ?array{sms: int, whatsapp: int, sender: ?string, at: string} */
    public static function summary(): ?array
    {
        $g = self::stored();

        return $g ? ['sms' => $g['sms'], 'whatsapp' => $g['whatsapp'], 'sender' => $g['sender'], 'at' => $g['at']] : null;
    }

    public static function available(): bool
    {
        return self::stored() !== null;
    }

    /** The licence server's relay for one channel. */
    public static function gateway(string $channel): SyncLyticsCredit
    {
        $g = self::stored();
        $status = app(Licence::class)->status();
        if (! $g || empty($status['checkin_url']) || empty($status['license_id'])) {
            throw new MessagingException('This copy has no SyncLytics message credit. Buy a bundle from SyncLytics, or use your own provider account.');
        }

        return new SyncLyticsCredit($channel, (string) $status['checkin_url'], (string) $status['license_id'], Licence::installationId(), $g['token']);
    }

    /** @return ?array{token: string, sms: int, whatsapp: int, sender: ?string, at: string} */
    private static function stored(): ?array
    {
        $raw = DB::table('system_meta')->where('key', self::KEY)->value('value');
        $g = $raw ? json_decode((string) $raw, true) : null;
        if (! is_array($g)) {
            return null;
        }
        try {
            $g['token'] = Crypt::decryptString((string) $g['token']);
        } catch (DecryptException) {
            return null; // another APP_KEY: the next check-in brings it again
        }

        return $g;
    }
}
