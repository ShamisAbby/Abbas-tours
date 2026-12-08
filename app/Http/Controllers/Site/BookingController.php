<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Tour;
use App\Services\Bookings;
use App\Services\Catalog;
use App\Services\Pricing;
use App\Support\SpamGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    /** Three-step wizard. Without ?tour= the visitor first picks an experience. */
    public function create(Request $r): View
    {
        $slug = (string) $r->query('tour', (string) old('tour_slug', ''));
        $tour = $slug !== '' ? Catalog::findPublic($slug) : null;
        seo()->set(['title' => $tour ? 'Buchungsanfrage: '.$tour->title : 'Buchungsanfrage', 'description' => 'Unverbindliche Buchungsanfrage für Ihren Ausflug oder Ihre Safari.', 'noindex' => true]);

        return view('site.booking.create', [
            'tour' => $tour,
            'tours' => Tour::query()->public()->orderBy('tour_type')->orderBy('title')->get(['id', 'title', 'slug', 'tour_type']),
            'pricing' => $tour ? Pricing::clientConfig($tour) : null,
            'submissionKey' => random_token(16),
            'pageType' => 'booking',
        ]);
    }

    public function store(Request $r): RedirectResponse
    {
        $tour = Catalog::findPublic((string) $r->input('tour_slug', '')) ?? abort(404, 'Dieses Erlebnis ist nicht verfügbar.');
        abort_if(SpamGuard::isSpam($r), 422, 'Ihre Anfrage konnte nicht verarbeitet werden. Bitte versuchen Sie es erneut.');
        $data = $this->check($r, [
            'travel_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'participants' => 'required|integer|between:1,99',
            'requirements' => 'nullable|string|max:2000',
            'name' => 'required|string|min:2|max:150',
            'email' => 'required|email|max:190',
            'phone' => ['required', self::PHONE],
            'country' => 'required|string|max:80',
            'special_requests' => 'nullable|string|max:3000',
            'consent' => 'accepted',
        ]);
        $participants = (int) $data['participants'];
        if ($participants < (int) $tour->min_participants || $participants > (int) $tour->max_participants) {
            $this->fail($r, 'participants', sprintf('Für dieses Erlebnis sind %d bis %d Teilnehmer möglich.', $tour->min_participants, $tour->max_participants));
        }
        $options = array_filter((array) $r->input('options', []), fn ($v) => ctype_digit((string) $v));
        $key = (string) $r->input('_sk', '');
        $key = preg_match('/^[a-f0-9]{32}$/', $key) ? $key : random_token(16);

        $result = Bookings::create($tour, $data + ['options' => $options, 'submission_key' => $key]);

        return redirect()->route('booking.thanks', ['reference' => $result['booking']->reference, 'token' => $result['token']]);
    }

    public function thanks(Request $r, string $reference): View
    {
        $b = Bookings::findByTracking($reference, (string) $r->query('token', '')) ?? abort(404);
        seo()->set(['title' => 'Vielen Dank für Ihre Anfrage', 'noindex' => true]);

        return view('site.booking.thanks', ['b' => $b, 'trackingUrl' => Bookings::trackingUrl($b, (string) $r->query('token')), 'pageType' => 'booking']);
    }

    public function statusForm(): View
    {
        seo()->set(['title' => 'Buchungsstatus prüfen', 'description' => 'Prüfen Sie den Status Ihrer Buchungsanfrage mit Buchungsnummer und E-Mail-Adresse.', 'noindex' => true]);

        return view('site.booking.status_form', ['pageType' => 'booking']);
    }

    public function statusLookup(Request $r): RedirectResponse
    {
        $data = $this->check($r, ['reference' => 'required|string|max:30', 'email' => 'required|email']);
        $b = Booking::query()->where('reference', strtoupper(trim($data['reference'])))->where('email', mb_strtolower($data['email']))->first();
        if (! $b) {
            return back()->withInput()->with('error', 'Wir konnten keine Buchung mit diesen Angaben finden. Bitte prüfen Sie Buchungsnummer und E-Mail-Adresse.');
        }

        return redirect()->to(Bookings::trackingUrl($b));
    }

    public function status(Request $r, string $reference): View|RedirectResponse
    {
        $b = Bookings::findByTracking($reference, (string) $r->query('token', ''));
        if (! $b) {
            return redirect()->route('status.form')->with('error', 'Der Link ist ungültig oder abgelaufen. Bitte geben Sie Ihre Buchungsnummer und E-Mail-Adresse ein.');
        }
        seo()->set(['title' => 'Buchung '.$b->reference, 'noindex' => true]);

        return view('site.booking.status', ['b' => $b, 'history' => $b->history, 'pageType' => 'booking']);
    }
}
