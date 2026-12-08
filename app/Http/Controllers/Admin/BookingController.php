<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\Tour;
use App\Services\Activity;
use App\Services\Bookings;
use App\Services\Mail\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BookingController extends AdminController
{
    public function index(Request $r): View
    {
        $status = (string) $r->query('status', '');
        $q = trim((string) $r->query('q', ''));
        $dateField = $r->query('date_field') === 'created' ? 'created_at' : 'travel_date';
        $rows = Booking::query()
            ->when($status === 'pending', fn ($w) => $w->whereIn('status', ['received', 'under_review']))
            ->when(isset(Booking::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('reference', 'like', "%$q%")->orWhere('customer_name', 'like', "%$q%")
                ->orWhere('email', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('tour_title', 'like', "%$q%")))
            ->when($r->query('from'), fn ($w, $from) => $w->whereDate($dateField, '>=', $from))
            ->when($r->query('to'), fn ($w, $to) => $w->whereDate($dateField, '<=', $to))
            ->when((int) $r->query('tour'), fn ($w, $tour) => $w->where('tour_id', $tour))
            ->when($r->query('sort'), fn ($w, $sort) => match ($sort) {
                'travel' => $w->orderBy('travel_date'),
                'oldest' => $w->orderBy('created_at'),
                default => $w->latest(),
            }, fn ($w) => $w->latest())
            ->paginate($this->perPage())->withQueryString();

        return view('admin.bookings.index', [
            'title' => 'Bookings', 'rows' => $rows, 'status' => $status, 'counts' => Bookings::counts(),
            'tours' => Tour::query()->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function show(Booking $booking): View
    {
        $booking->load(['history.admin:id,name', 'messages.admin:id,name', 'confirmer:id,name', 'tour']);

        return view('admin.bookings.show', [
            'title' => 'Booking '.$booking->reference, 'back' => route('admin.bookings.index'), 'b' => $booking,
            'emails' => $booking->emailLogs()->get(),
            'trackingUrl' => Bookings::trackingUrl($booking),
        ]);
    }

    public function status(Request $r, Booking $booking): RedirectResponse
    {
        $final = $r->input('final_total');
        $result = Bookings::changeStatus(
            $booking, (string) $r->input('to'), $this->me(), mb_substr(trim((string) $r->input('note', '')), 0, 2000),
            $final !== null && $final !== '' ? (float) str_replace(',', '.', (string) $final) : null, $r->boolean('notify'),
        );
        $flash = ! $result['ok'] ? 'error' : (($result['email']['status'] ?? '') === 'failed' ? 'warning' : 'success');

        return redirect()->route('admin.bookings.show', $booking)->with($flash, $result['message']);
    }

    public function message(Request $r, Booking $booking): RedirectResponse
    {
        $data = $this->check($r, ['subject' => 'required|string|max:200', 'body' => 'required|string|max:10000']);
        $res = Notifier::bookingMessage($booking, $data['subject'], $data['body'], $r->boolean('include_link') ? Bookings::trackingUrl($booking) : '');
        $booking->messages()->create(['admin_id' => $this->me()->id, 'subject' => $data['subject'], 'body' => $data['body'], 'email_log_id' => $res['id']]);
        Activity::log('booking.message', 'Sent message to '.$booking->customer_name.' ('.$booking->reference.')', 'booking', $booking->id);

        return $res['status'] === 'failed'
            ? redirect()->route('admin.bookings.show', $booking)->with('error', 'The message was saved but the email failed: '.$res['error'])
            : $this->ok('admin.bookings.show', 'Message sent to '.$booking->email.'.', $booking);
    }

    public function resend(Booking $booking): RedirectResponse
    {
        if (! in_array($booking->status, ['confirmed', 'completed'], true)) {
            return redirect()->route('admin.bookings.show', $booking)->with('error', 'Only confirmed bookings have a PDF confirmation.');
        }
        $res = Bookings::sendConfirmation($booking);
        Activity::log('booking.resend', 'Resent PDF confirmation '.$booking->reference, 'booking', $booking->id);

        return $res['status'] === 'failed'
            ? redirect()->route('admin.bookings.show', $booking)->with('error', 'Email failed: '.$res['error'])
            : $this->ok('admin.bookings.show', 'The PDF confirmation was sent again to '.$booking->email.'.', $booking);
    }

    public function notes(Request $r, Booking $booking): RedirectResponse
    {
        $booking->update(['internal_notes' => mb_substr((string) $r->input('internal_notes', ''), 0, 5000)]);

        return $this->ok('admin.bookings.show', 'Internal notes saved.', $booking);
    }

    public function pdf(Booking $booking): Response|RedirectResponse
    {
        if (! in_array($booking->status, ['confirmed', 'completed'], true)) {
            return redirect()->route('admin.bookings.show', $booking)->with('error', 'The PDF is generated when the booking is confirmed.');
        }

        return response(Bookings::pdf($booking), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Buchungsbestaetigung-'.$booking->reference.'.pdf"',
        ]);
    }
}
