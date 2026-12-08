<?php

namespace App\Http\Controllers\Admin;

use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailLogController extends AdminController
{
    public const TYPES = [
        'booking_received' => 'Booking received (customer)', 'booking_confirmed' => 'Booking confirmed + PDF (customer)',
        'booking_rejected' => 'Booking rejected (customer)', 'booking_cancelled' => 'Booking cancelled (customer)',
        'booking_message' => 'Booking message (customer)', 'contact_received' => 'Contact received (customer)',
        'quote_received' => 'Quote received (customer)', 'inquiry_reply' => 'Inquiry reply (customer)',
        'staff_new_booking' => 'New booking (staff)', 'staff_new_contact' => 'New contact (staff)', 'staff_new_quote' => 'New quote (staff)',
        'staff_system' => 'System notice (staff)', 'password_reset' => 'Password reset', 'test' => 'Test email',
    ];

    public function index(Request $r): View
    {
        $s = (string) $r->query('status', '');
        $t = (string) $r->query('type', '');
        $q = trim((string) $r->query('q', ''));
        $rows = EmailLog::query()
            ->when(in_array($s, ['sent', 'failed', 'queued', 'logged'], true), fn ($w) => $w->where('status', $s))
            ->when(isset(self::TYPES[$t]), fn ($w) => $w->where('type', $t))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('recipient', 'like', "%$q%")->orWhere('subject', 'like', "%$q%")))
            ->when($r->query('from'), fn ($w, $from) => $w->whereDate('created_at', '>=', $from))
            ->when($r->query('to'), fn ($w, $to) => $w->whereDate('created_at', '<=', $to))
            ->orderByDesc('id')->paginate(40)->withQueryString();

        return view('admin.emails.index', ['title' => 'Email logs', 'rows' => $rows]);
    }
}
