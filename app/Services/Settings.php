<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Key/value site settings editable in Admin → Settings. Secrets (SMTP password) are
 * encrypted at rest with APP_KEY and are never sent back to the browser.
 */
final class Settings
{
    public const ENCRYPTED = ['smtp_password'];

    public const DEFAULTS = [
        'company_name' => 'Abbas Private Guide Zanzibar',
        'company_tagline' => 'Private Ausflüge auf Sansibar & Safaris in Tansania',
        'company_description' => '',
        'company_address' => '',
        'company_email' => '',
        'company_phone' => '',
        'whatsapp_number' => '',
        'company_logo' => '',
        'company_logo_light' => '',
        'favicon' => '',
        'company_registration' => '',
        'company_license' => '',
        'google_maps_embed' => '',
        'social_facebook' => '',
        'social_instagram' => '',
        'social_tiktok' => '',
        'social_youtube' => '',
        'social_tripadvisor' => '',
        'notify_booking_emails' => '',
        'notify_quote_emails' => '',
        'notify_contact_emails' => '',
        'notify_system_emails' => '',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_encryption' => 'tls',
        'mail_from_address' => '',
        'mail_from_name' => '',
        'maintenance_mode' => '0',
        'maintenance_message' => 'Wir arbeiten gerade an unserer Website und sind in Kürze wieder für Sie da.',
        'google_site_verification' => '',
        'default_og_image' => '',
        'analytics_salt' => '',
        'analytics_salt_day' => '',
        'topbar_text' => '',
        'topbar_link' => '',
        'topbar_link_label' => '',
        'booking_terms_note' => 'Ihre Anfrage ist unverbindlich. Die Buchung wird erst nach unserer persönlichen Bestätigung verbindlich.',
    ];

    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            self::$all = Cache::remember('settings.all', 3600, fn () => Setting::query()->pluck('setting_value', 'setting_key')->all());
        }

        return array_merge(self::DEFAULTS, self::$all);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $all = self::all();
        } catch (\Throwable) {
            return $default ?? (self::DEFAULTS[$key] ?? null);
        }
        $value = $all[$key] ?? null;
        if (in_array($key, self::ENCRYPTED, true)) {
            if (! $value) {
                return $default;
            }
            try {
                return Crypt::decryptString($value);
            } catch (\Throwable) {
                return $default;
            }
        }

        return ($value === null || $value === '') ? ($default ?? $value) : $value;
    }

    public static function set(string $key, mixed $value): void
    {
        if (in_array($key, self::ENCRYPTED, true)) {
            $value = ($value === null || $value === '') ? '' : Crypt::encryptString((string) $value);
        }
        $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
        Setting::query()->updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        self::flush();
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            self::set($k, $v);
        }
    }

    /** Forget the per-request copy (the shared cache stays). */
    public static function resetRequestCache(): void
    {
        self::$all = null;
    }

    public static function flush(): void
    {
        self::$all = null;
        Cache::forget('settings.all');
    }

    public static function companyName(): string
    {
        return (string) (self::get('company_name') ?: config('app.name'));
    }

    /** Settings that still need the owner's input — listed on the admin dashboard. */
    public static function missingSetup(): array
    {
        $checks = [
            'company_name' => 'Company name',
            'company_email' => 'Contact email',
            'company_phone' => 'Phone number',
            'whatsapp_number' => 'WhatsApp number',
            'company_address' => 'Company address (needed for Impressum)',
            'company_logo' => 'Company logo',
            'smtp_host' => 'SMTP email server',
            'mail_from_address' => 'Sender email address',
            'notify_booking_emails' => 'Booking notification recipients',
        ];
        $missing = [];
        foreach ($checks as $key => $label) {
            if (trim((string) self::get($key, '')) === '') {
                $missing[$key] = $label;
            }
        }

        return $missing;
    }
}
