<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Spam protection for public forms: a hidden honeypot field plus a signed time stamp.
 * Bots that fill every field, or submit faster than a human could (under 3 seconds),
 * are rejected. The stamp is signed with APP_KEY so it cannot be forged.
 */
final class SpamGuard
{
    public static function stamp(): string
    {
        $t = (string) time();

        return $t.'.'.hash_hmac('sha256', $t, config('app.key').'form');
    }

    public static function isSpam(Request $r): bool
    {
        if (trim((string) $r->input('website', '')) !== '') {
            return true;
        }
        if (! preg_match('/^(\d+)\.([a-f0-9]{64})$/', (string) $r->input('_ts', ''), $m)) {
            return true;
        }
        if (! hash_equals(hash_hmac('sha256', $m[1], config('app.key').'form'), $m[2])) {
            return true;
        }
        $elapsed = time() - (int) $m[1];

        return $elapsed < (int) config('site.spam_min_seconds', 3) || $elapsed > 86400 * 2;
    }
}
