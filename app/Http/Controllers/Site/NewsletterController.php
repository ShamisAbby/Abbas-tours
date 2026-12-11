<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Services\Mail\Notifier;
use App\Support\SpamGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/** Newsletter with double opt-in (GDPR): sign-up sends a confirmation link; only confirmed addresses count. */
class NewsletterController extends Controller
{
    private const THANKS = 'Fast geschafft! Wir haben Ihnen eine E-Mail mit einem Bestätigungslink gesendet. Bitte bestätigen Sie Ihre Anmeldung (auch im Spam-Ordner nachsehen).';

    public function subscribe(Request $r): RedirectResponse
    {
        $back = redirect()->to(url()->previous(url('/')).'#newsletter');
        if (SpamGuard::isSpam($r)) {
            return $back->with('nl_ok', self::THANKS);
        }
        $v = Validator::make($r->all(), ['email' => 'required|email:rfc|max:190', 'consent' => 'accepted'], [
            'email.required' => 'Bitte geben Sie Ihre E-Mail-Adresse ein.', 'email.email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'consent.accepted' => 'Bitte stimmen Sie dem Erhalt des Newsletters zu.',
        ]);
        if ($v->fails()) {
            return $back->with('nl_err', $v->errors()->first());
        }
        $email = mb_strtolower(trim((string) $r->input('email')));
        $sub = Subscriber::query()->where('email', $email)->first();
        if ($sub && $sub->status === 'confirmed') {
            return $back->with('nl_ok', 'Diese E-Mail-Adresse ist bereits für den Newsletter angemeldet. Vielen Dank!');
        }
        if (! $sub) {
            $sub = Subscriber::query()->create(['email' => $email, 'token' => random_token(24), 'status' => 'pending', 'source' => mb_substr((string) $r->input('source', 'footer'), 0, 60), 'consented_at' => now()]);
        } else {
            $sub->update(['status' => 'pending', 'consented_at' => now(), 'unsubscribed_at' => null]);
        }
        try {
            Notifier::newsletterConfirm($sub);
        } catch (\Throwable $e) {
            Log::error('Newsletter confirmation failed: '.$e->getMessage());
        }

        return $back->with('nl_ok', self::THANKS);
    }

    public function confirm(string $token): RedirectResponse
    {
        $sub = Subscriber::query()->where('token', $token)->first();
        if (! $sub) {
            return redirect('/')->with('error', 'Dieser Bestätigungslink ist ungültig oder abgelaufen.');
        }
        if ($sub->status !== 'confirmed') {
            $sub->update(['status' => 'confirmed', 'confirmed_at' => now(), 'unsubscribed_at' => null]);
        }

        return redirect('/')->with('success', 'Vielen Dank! Ihre Anmeldung zum Newsletter ist bestätigt.');
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        $sub = Subscriber::query()->where('token', $token)->first();
        if ($sub && $sub->status !== 'unsubscribed') {
            $sub->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        }

        return redirect('/')->with('success', 'Sie wurden vom Newsletter abgemeldet.');
    }
}
