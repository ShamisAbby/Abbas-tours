<?php

namespace App\Http\Controllers\Admin;

use App\Services\Activity;
use App\Services\Catalog;
use App\Services\Mail\Notifier;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class SettingsController extends AdminController
{
    private const GROUPS = [
        'company' => ['company_name', 'company_tagline', 'company_description', 'company_address', 'company_email', 'company_phone', 'whatsapp_number', 'company_logo', 'company_logo_light', 'favicon', 'company_registration', 'company_license', 'google_maps_embed', 'social_facebook', 'social_instagram', 'social_tiktok', 'social_youtube', 'social_tripadvisor', 'topbar_text', 'topbar_link', 'topbar_link_label'],
        'notifications' => ['notify_booking_emails', 'notify_quote_emails', 'notify_contact_emails', 'notify_system_emails'],
        'email' => ['smtp_host', 'smtp_port', 'smtp_username', 'smtp_encryption', 'mail_from_address', 'mail_from_name'],
        'seo' => ['google_site_verification', 'default_og_image', 'booking_terms_note'],
    ];

    public function edit(Request $r): View
    {
        $values = [];
        foreach (self::GROUPS as $keys) {
            foreach ($keys as $k) {
                $values[$k] = (string) Settings::get($k, '');
            }
        }

        return view('admin.settings.index', [
            'title' => 'Settings', 'tab' => (string) $r->query('tab', 'company'), 'v' => $values,
            // The stored SMTP password is never sent back to the browser.
            'hasSmtpPassword' => (string) Settings::get('smtp_password', '') !== '',
            'missing' => Settings::missingSetup(),
        ]);
    }

    public function update(Request $r): RedirectResponse
    {
        $tab = (string) $r->input('tab', 'company');
        if (! isset(self::GROUPS[$tab])) {
            return back()->with('error', 'Unknown settings group.');
        }
        $rules = match ($tab) {
            'company' => ['company_name' => 'required|string|max:150', 'company_email' => 'nullable|email', 'company_phone' => ['nullable', self::PHONE], 'whatsapp_number' => ['nullable', self::PHONE], 'social_facebook' => 'nullable|url', 'social_instagram' => 'nullable|url', 'social_tiktok' => 'nullable|url', 'social_youtube' => 'nullable|url', 'social_tripadvisor' => 'nullable|url'],
            'email' => ['smtp_host' => 'nullable|string|max:190', 'smtp_port' => 'nullable|integer|between:1,65535', 'smtp_encryption' => 'required|in:tls,ssl,none', 'mail_from_address' => 'nullable|email', 'mail_from_name' => 'nullable|string|max:150'],
            'notifications' => array_fill_keys(self::GROUPS['notifications'], ['nullable', 'string', function ($attr, $value, $fail) {
                foreach (preg_split('/[\s,;]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $addr) {
                    if (! filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                        $fail('"'.$addr.'" is not a valid email address.');
                    }
                }
            }]),
            default => [],
        };
        $this->check($r, $rules);
        $changed = [];
        foreach (self::GROUPS[$tab] as $k) {
            $val = trim((string) $r->input($k, ''));
            if ($k === 'google_maps_embed' && $val !== '' && preg_match('#src="([^"]+)"#', $val, $m)) {
                $val = $m[1];
            }
            if ($val !== (string) Settings::get($k, '')) {
                $changed[] = $k;
            }
            Settings::set($k, $val);
        }
        if ($tab === 'email') {
            // The password field is never pre-filled; leaving it empty keeps the stored password.
            if ($r->boolean('smtp_password_clear')) {
                Settings::set('smtp_password', '');
                $changed[] = 'smtp_password (cleared)';
            } elseif (($pw = (string) $r->input('smtp_password', '')) !== '') {
                Settings::set('smtp_password', $pw);
                $changed[] = 'smtp_password';
            }
        }
        Catalog::forgetCaches();
        Cache::forget('sitemap.xml');
        Cache::forget('llms.txt');
        Activity::log('settings.updated', 'Updated '.$tab.' settings'.($changed ? ': '.implode(', ', $changed) : ''), 'settings');

        return redirect()->route('admin.settings', ['tab' => $tab])->with('success', 'Settings saved.');
    }

    public function testEmail(Request $r): RedirectResponse
    {
        $to = trim((string) $r->input('test_to', '')) ?: $this->me()->email;
        $back = redirect()->route('admin.settings', ['tab' => 'email']);
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return $back->with('error', 'Enter a valid email address for the test.');
        }
        $res = Notifier::test($to);
        Activity::log('settings.test_email', 'Sent test email to '.$to.' ('.$res['status'].')', 'settings');

        return match ($res['status']) {
            'sent' => $back->with('success', 'Test email sent to '.$to.'. Check the inbox (and spam folder).'),
            'logged' => $back->with('warning', 'No SMTP server is configured and MAIL_MAILER=log is active, so the email was written to storage/logs instead of being sent.'),
            default => $back->with('error', 'The test email failed: '.$res['error']),
        };
    }
}
