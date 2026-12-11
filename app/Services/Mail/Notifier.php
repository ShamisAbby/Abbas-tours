<?php

namespace App\Services\Mail;

use App\Mail\BrandedMail;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Inquiry;
use App\Services\Settings;

/** Every outgoing email: German for customers, English for staff. */
final class Notifier
{
    // ---------- Customer (German) ----------

    public static function bookingReceived(Booking $b, string $trackingUrl): array
    {
        return Mailer::send($b->email, new BrandedMail('Ihre Buchungsanfrage '.$b->reference.' ist eingegangen', 'booking_received', ['b' => $b, 'trackingUrl' => $trackingUrl, 'preheader' => 'Wir haben Ihre Buchungsanfrage erhalten.']), 'booking_received', 'booking', $b->id);
    }

    public static function bookingConfirmed(Booking $b, string $pdf, string $trackingUrl): array
    {
        $mail = new BrandedMail('Buchungsbestätigung '.$b->reference, 'booking_confirmed', ['b' => $b, 'trackingUrl' => $trackingUrl, 'preheader' => 'Ihre Buchung ist bestätigt.'], [
            ['name' => 'Buchungsbestaetigung-'.$b->reference.'.pdf', 'content' => $pdf, 'mime' => 'application/pdf'],
        ]);

        return Mailer::send($b->email, $mail, 'booking_confirmed', 'booking', $b->id);
    }

    public static function bookingRejected(Booking $b, string $reason): array
    {
        return Mailer::send($b->email, new BrandedMail('Ihre Buchungsanfrage '.$b->reference, 'booking_status', ['b' => $b, 'kind' => 'rejected', 'reason' => $reason, 'preheader' => 'Information zu Ihrer Buchungsanfrage']), 'booking_rejected', 'booking', $b->id);
    }

    public static function bookingCancelled(Booking $b, string $reason): array
    {
        return Mailer::send($b->email, new BrandedMail('Stornierung Ihrer Buchung '.$b->reference, 'booking_status', ['b' => $b, 'kind' => 'cancelled', 'reason' => $reason, 'preheader' => 'Ihre Buchung wurde storniert']), 'booking_cancelled', 'booking', $b->id);
    }

    public static function bookingMessage(Booking $b, string $subject, string $message, string $trackingUrl = ''): array
    {
        return Mailer::send($b->email, new BrandedMail($subject, 'message', ['greetingName' => $b->customer_name, 'body' => $message, 'reference' => $b->reference, 'trackingUrl' => $trackingUrl]), 'booking_message', 'booking', $b->id);
    }

    public static function inquiryReceived(Inquiry $i): array
    {
        $isQuote = $i->type === 'quote';
        $subject = $isQuote ? 'Ihre Angebotsanfrage ist eingegangen' : 'Vielen Dank für Ihre Nachricht';

        return Mailer::send($i->email, new BrandedMail($subject, 'inquiry_received', ['i' => $i, 'isQuote' => $isQuote, 'preheader' => 'Wir haben Ihre Nachricht erhalten.']), $isQuote ? 'quote_received' : 'contact_received', 'inquiry', $i->id);
    }

    public static function inquiryReply(Inquiry $i, string $subject, string $message): array
    {
        $mail = new BrandedMail($subject, 'message', ['greetingName' => $i->name, 'body' => $message, 'reference' => null, 'trackingUrl' => ''], [], Settings::get('company_email') ?: null);

        return Mailer::send($i->email, $mail, 'inquiry_reply', 'inquiry', $i->id);
    }

    public static function newsletterConfirm(\App\Models\Subscriber $s): array
    {
        return Mailer::send($s->email, new BrandedMail('Bitte bestätigen Sie Ihre Newsletter-Anmeldung', 'newsletter_confirm', ['confirmUrl' => url('newsletter/bestaetigen/'.$s->token), 'preheader' => 'Ein Klick, und Sie sind dabei.']), 'newsletter_confirm', 'subscriber', $s->id);
    }

    // ---------- Staff (English) ----------

    public static function staffNewBooking(Booking $b): void
    {
        foreach (self::staffRecipients('notify_booking_emails', 'notify_bookings', 'bookings') as $to) {
            $mail = new BrandedMail('New booking request '.$b->reference.' – '.$b->tour_title, 'staff_booking', ['b' => $b, 'adminUrl' => route('admin.bookings.show', $b->id)], [], $b->email, 'en');
            Mailer::send($to, $mail, 'staff_new_booking', 'booking', $b->id);
        }
    }

    public static function staffNewInquiry(Inquiry $i): void
    {
        $isQuote = $i->type === 'quote';
        foreach (self::staffRecipients($isQuote ? 'notify_quote_emails' : 'notify_contact_emails', 'notify_inquiries', 'inquiries') as $to) {
            $mail = new BrandedMail(($isQuote ? 'New quote request from ' : 'New contact message from ').$i->name, 'staff_inquiry', ['i' => $i, 'isQuote' => $isQuote, 'adminUrl' => route('admin.inquiries.show', $i->id)], [], $i->email, 'en');
            Mailer::send($to, $mail, $isQuote ? 'staff_new_quote' : 'staff_new_contact', 'inquiry', $i->id);
        }
    }

    public static function staffSystem(string $subject, string $message): void
    {
        foreach (self::staffRecipients('notify_system_emails', 'notify_system', null, true) as $to) {
            Mailer::send($to, new BrandedMail('[System] '.$subject, 'staff_system', ['heading' => $subject, 'body' => $message], [], null, 'en'), 'staff_system');
        }
    }

    public static function passwordReset(Admin $admin, string $resetUrl): array
    {
        return Mailer::send($admin->email, new BrandedMail('Reset your admin password', 'password_reset', ['admin' => $admin, 'resetUrl' => $resetUrl], [], null, 'en'), 'password_reset', 'admin', $admin->id);
    }

    public static function test(string $to): array
    {
        $mail = new BrandedMail('Test email – '.Settings::companyName(), 'staff_system', ['heading' => 'Test email', 'body' => 'Your email settings work. This test email was sent from the admin dashboard on '.now()->format('d M Y, H:i').'.'], [], null, 'en');

        return Mailer::send($to, $mail, 'test');
    }

    /** Recipients = addresses from settings + active admins who opted in and may see the module. */
    public static function staffRecipients(string $settingKey, string $adminFlag, ?string $permission, bool $superOnly = false): array
    {
        $emails = preg_split('/[\s,;]+/', (string) Settings::get($settingKey, '')) ?: [];
        foreach (Admin::query()->where('is_active', true)->where($adminFlag, true)->get() as $admin) {
            if ($superOnly && ! $admin->isSuper()) {
                continue;
            }
            if ($permission && ! $admin->hasPermission($permission)) {
                continue;
            }
            $emails[] = $admin->email;
        }
        $emails = array_filter(array_map('trim', $emails), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL));

        return array_values(array_unique(array_map('strtolower', $emails)));
    }
}
