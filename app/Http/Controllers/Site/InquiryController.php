<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Services\Mail\Notifier;
use App\Support\SpamGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class InquiryController extends Controller
{
    public function contact(): View
    {
        seo()->set(['title' => 'Kontakt', 'description' => 'Kontaktieren Sie uns für Ihre privaten Ausflüge auf Sansibar oder Ihre Safari in Tansania – per Formular, E-Mail, Telefon oder WhatsApp.', 'canonical' => route('contact')])
            ->breadcrumbs(['Kontakt' => null]);

        return view('site.contact', ['pageType' => 'page']);
    }

    public function submitContact(Request $r): RedirectResponse|JsonResponse
    {
        if (SpamGuard::isSpam($r)) {
            return $this->pretend($r);
        }
        $this->store($r, 'contact', [
            'name' => 'required|string|max:150', 'email' => 'required|email|max:190', 'phone' => ['nullable', self::PHONE],
            'subject' => 'nullable|string|max:200', 'message' => 'required|string|min:10|max:5000', 'consent' => 'accepted',
        ]);

        return redirect()->route('contact')->with('success', 'Vielen Dank für Ihre Nachricht! Wir haben Ihnen eine Eingangsbestätigung per E-Mail gesendet und melden uns in Kürze.');
    }

    /** Quote request from the popup (AJAX, JSON) or a normal form post. */
    public function submitQuote(Request $r): RedirectResponse|JsonResponse
    {
        if (SpamGuard::isSpam($r)) {
            return $this->pretend($r);
        }
        $this->store($r, 'quote', [
            'name' => 'required|string|max:150', 'email' => 'required|email|max:190', 'phone' => ['nullable', self::PHONE],
            'tour_interest' => 'required|string|max:200', 'travel_date' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            'people' => 'required|integer|between:1,60', 'message' => 'nullable|string|max:5000', 'consent' => 'accepted',
        ]);
        $msg = 'Vielen Dank! Ihre Angebotsanfrage ist eingegangen. Sie erhalten in Kürze eine Bestätigung per E-Mail; ein persönliches Angebot folgt.';

        return $r->expectsJson() ? response()->json(['ok' => true, 'message' => $msg]) : back()->with('success', $msg);
    }

    /** Spam: pretend success so bots learn nothing. */
    private function pretend(Request $r): RedirectResponse|JsonResponse
    {
        return $r->expectsJson() ? response()->json(['ok' => true, 'message' => 'Vielen Dank!']) : back()->with('success', 'Vielen Dank!');
    }

    private function store(Request $r, string $type, array $rules): void
    {
        $data = $this->check($r, $rules);
        $key = (string) $r->input('_sk');
        $key = preg_match('/^[a-f0-9]{32,64}$/', $key) ? $key : random_token(16);
        if (Inquiry::query()->where('submission_key', $key)->exists()) {
            return; // double click / refresh — already stored
        }
        $inquiry = Inquiry::query()->create([
            'type' => $type,
            'name' => $data['name'], 'email' => mb_strtolower($data['email']), 'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? null, 'tour_interest' => $data['tour_interest'] ?? null,
            'travel_date' => $data['travel_date'] ?? null, 'people' => isset($data['people']) ? (int) $data['people'] : null,
            'message' => $data['message'] ?? null, 'status' => 'new',
            'source_url' => mb_substr((string) $r->input('source', $r->header('Referer', '')), 0, 250),
            'submission_key' => $key,
        ]);
        try {
            Notifier::inquiryReceived($inquiry);
            Notifier::staffNewInquiry($inquiry);
        } catch (\Throwable $e) {
            Log::error('Inquiry notification failed: '.$e->getMessage());
        }
    }
}
