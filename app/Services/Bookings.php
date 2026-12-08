<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Tour;
use App\Services\Mail\Notifier;
use App\Services\Pdf\BookingPdf;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Booking lifecycle. A booking request always starts as "received" and is never confirmed
 * automatically — only an administrator can confirm it, which generates and emails the PDF.
 */
final class Bookings
{
    public static function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $ref = 'BK-'.now()->format('ymd').'-'.$suffix;
        } while (Booking::query()->where('reference', $ref)->exists());

        return $ref;
    }

    /**
     * Creates a booking request (status "received"). Prices are recalculated server-side.
     *
     * @return array{booking: Booking, token: string, duplicate: bool}
     */
    public static function create(Tour $tour, array $data): array
    {
        $existing = Booking::query()->where('submission_key', $data['submission_key'])->first()
            // Same person, same tour and date within 10 minutes → treat as a double submit.
            ?? Booking::query()->where('email', mb_strtolower($data['email']))->where('tour_id', $tour->id)
                ->whereDate('travel_date', $data['travel_date'])->where('created_at', '>=', now()->subMinutes(10))->latest('id')->first();
        if ($existing) {
            return ['booking' => $existing, 'token' => self::token($existing), 'duplicate' => true];
        }

        $quote = Pricing::quote($tour, (int) $data['participants'], $data['options'] ?? []);
        $token = random_token(24);

        $booking = DB::transaction(function () use ($tour, $data, $quote, $token) {
            $booking = Booking::query()->create([
                'reference' => self::newReference(),
                'tracking_token_hash' => hash('sha256', $token),
                'tracking_token_enc' => Crypt::encryptString($token),
                'tour_id' => $tour->id,
                'tour_title' => $tour->title,
                'travel_date' => $data['travel_date'],
                'participants' => (int) $data['participants'],
                'options' => $quote['options'],
                'requirements' => $data['requirements'] ?? null ?: null,
                'customer_name' => $data['name'],
                'email' => mb_strtolower($data['email']),
                'phone' => $data['phone'],
                'country' => $data['country'],
                'special_requests' => $data['special_requests'] ?? null ?: null,
                'base_total' => $quote['base_total'],
                'options_total' => $quote['options_total'],
                'estimated_total' => $quote['total'],
                'price_on_request' => $quote['on_request'],
                'price_breakdown' => ['per_person' => $quote['per_person'], 'tier' => $quote['tier'], 'mode' => $tour->pricing_mode, 'tier_type' => $tour->tier_price_type],
                'status' => 'received',
                'submission_key' => $data['submission_key'],
            ]);
            $booking->history()->create(['from_status' => null, 'to_status' => 'received', 'note' => 'Booking request submitted on the website']);

            return $booking;
        });

        try {
            Notifier::bookingReceived($booking, self::trackingUrl($booking, $token));
            Notifier::staffNewBooking($booking);
        } catch (\Throwable $e) {
            Log::error('Booking notification failed: '.$e->getMessage());
        }

        return ['booking' => $booking, 'token' => $token, 'duplicate' => false];
    }

    public static function token(Booking $booking): string
    {
        try {
            return Crypt::decryptString((string) $booking->tracking_token_enc);
        } catch (\Throwable) {
            return '';
        }
    }

    public static function trackingUrl(Booking $booking, ?string $token = null): string
    {
        return route('status.show', ['reference' => $booking->reference, 'token' => $token ?? self::token($booking)]);
    }

    public static function findByTracking(string $reference, string $token): ?Booking
    {
        $b = Booking::query()->where('reference', $reference)->first();
        if (! $b || $token === '' || ! hash_equals($b->tracking_token_hash, hash('sha256', $token))) {
            return null;
        }

        return $b;
    }

    /**
     * Manual status change by an administrator. Confirming generates the PDF and emails it.
     *
     * @return array{ok:bool, message:string, email:?array}
     */
    public static function changeStatus(Booking $booking, string $to, Admin $admin, string $note = '', ?float $finalTotal = null, bool $notify = true): array
    {
        $from = $booking->status;
        if (! in_array($to, Booking::TRANSITIONS[$from] ?? [], true)) {
            return ['ok' => false, 'message' => sprintf('A booking cannot move from "%s" to "%s".', Booking::label($from, 'en'), Booking::label($to, 'en')), 'email' => null];
        }
        DB::transaction(function () use ($booking, $to, $from, $admin, $note, $finalTotal) {
            $update = ['status' => $to];
            if ($to === 'confirmed') {
                $update['confirmed_at'] = now();
                $update['confirmed_by'] = $admin->id;
                if ($finalTotal !== null && $finalTotal > 0) {
                    $update['estimated_total'] = round($finalTotal, 2);
                    $update['price_on_request'] = false;
                }
            }
            $booking->update($update);
            $booking->history()->create(['from_status' => $from, 'to_status' => $to, 'note' => $note ?: null, 'admin_id' => $admin->id]);
        });

        Activity::log('booking.'.$to, sprintf('%s → %s: %s (%s)', Booking::label($from, 'en'), Booking::label($to, 'en'), $booking->reference, $booking->customer_name), 'booking', $booking->id, $admin);

        if ($to === 'confirmed') {
            $email = self::sendConfirmation($booking);
            $msg = $email['status'] === 'failed'
                ? 'Booking confirmed and PDF generated, but the email could not be sent: '.$email['error'].' — you can resend it from this page.'
                : 'Booking confirmed. The PDF confirmation was emailed to the customer.';

            return ['ok' => true, 'message' => $msg, 'email' => $email];
        }
        $email = null;
        if ($notify && $to === 'rejected') {
            $email = Notifier::bookingRejected($booking, $note);
        } elseif ($notify && $to === 'cancelled') {
            $email = Notifier::bookingCancelled($booking, $note);
        }
        $msg = 'Status changed to '.Booking::label($to, 'en').'.';
        if ($email) {
            $msg .= $email['status'] === 'failed' ? ' Customer email failed: '.$email['error'] : ' The customer was notified by email.';
        }

        return ['ok' => true, 'message' => $msg, 'email' => $email];
    }

    /** PDF confirmation, stored privately in storage/app/private/pdf (not web-accessible). */
    public static function pdf(Booking $booking, bool $regenerate = false): string
    {
        $disk = Storage::disk('local');
        $path = 'pdf/'.preg_replace('/[^A-Z0-9\-]/', '', $booking->reference).'.pdf';
        if ($regenerate || ! $disk->exists($path)) {
            $disk->put($path, BookingPdf::generate($booking));
            $booking->forceFill(['pdf_path' => $path])->save();
        }

        return (string) $disk->get($path);
    }

    public static function sendConfirmation(Booking $booking): array
    {
        return Notifier::bookingConfirmed($booking, self::pdf($booking, true), self::trackingUrl($booking));
    }

    public static function counts(): array
    {
        $rows = Booking::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');
        $out = array_fill_keys(array_keys(Booking::STATUSES), 0);
        foreach ($rows as $status => $n) {
            $out[$status] = (int) $n;
        }

        return $out;
    }
}
