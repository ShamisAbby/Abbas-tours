<?php

namespace App\Http\Controllers\Admin;

use App\Models\Inquiry;
use App\Services\Activity;
use App\Services\Mail\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InquiryController extends AdminController
{
    public function index(Request $r): View
    {
        $status = (string) $r->query('status', '');
        $type = (string) $r->query('type', '');
        $q = trim((string) $r->query('q', ''));
        $rows = Inquiry::query()
            ->when(isset(Inquiry::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->when(isset(Inquiry::TYPES[$type]), fn ($w) => $w->where('type', $type))
            ->when($q !== '', fn ($w) => $w->where(function ($x) use ($q) {
                foreach (['name', 'email', 'phone', 'subject', 'message', 'tour_interest'] as $col) {
                    $x->orWhere($col, 'like', "%$q%");
                }
            }))
            ->when($r->query('from'), fn ($w, $from) => $w->whereDate('created_at', '>=', $from))
            ->when($r->query('to'), fn ($w, $to) => $w->whereDate('created_at', '<=', $to))
            ->latest()->paginate($this->perPage())->withQueryString();

        return view('admin.inquiries.index', [
            'title' => 'Inquiries', 'rows' => $rows, 'status' => $status, 'type' => $type,
            'counts' => Inquiry::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status')->all(),
        ]);
    }

    public function show(Inquiry $inquiry): View
    {
        if ($inquiry->status === 'new') {
            // Automatically marked as "Opened" when an administrator views it.
            $inquiry->update(['status' => 'opened', 'opened_at' => now(), 'opened_by' => $this->me()->id]);
        }
        $inquiry->load(['replies.admin:id,name', 'replies.emailLog', 'opener:id,name']);

        return view('admin.inquiries.show', [
            'title' => ($inquiry->type === 'quote' ? 'Quote request' : 'Message').' from '.$inquiry->name,
            'back' => route('admin.inquiries.index'), 'i' => $inquiry,
        ]);
    }

    public function reply(Request $r, Inquiry $inquiry): RedirectResponse
    {
        $data = $this->check($r, ['subject' => 'required|string|max:200', 'body' => 'required|string|max:10000']);
        $res = Notifier::inquiryReply($inquiry, $data['subject'], $data['body']);
        $inquiry->replies()->create(['admin_id' => $this->me()->id, 'subject' => $data['subject'], 'body' => $data['body'], 'email_log_id' => $res['id']]);
        if ($res['status'] !== 'failed') {
            $inquiry->update(['status' => 'replied']);
        }
        Activity::log('inquiry.reply', 'Replied to '.$inquiry->name, 'inquiry', $inquiry->id);

        return $res['status'] === 'failed'
            ? redirect()->route('admin.inquiries.show', $inquiry)->with('error', 'Reply saved, but the email failed: '.$res['error'])
            : $this->ok('admin.inquiries.show', 'Reply sent to '.$inquiry->email.'.', $inquiry);
    }

    public function status(Request $r, Inquiry $inquiry): RedirectResponse
    {
        $to = (string) $r->input('status');
        if (! isset(Inquiry::STATUSES[$to])) {
            return back()->with('error', 'Invalid status.');
        }
        $inquiry->update(['status' => $to]);
        Activity::log('inquiry.status', 'Inquiry from '.$inquiry->name.' marked '.$to, 'inquiry', $inquiry->id);

        return $this->ok('admin.inquiries.show', 'Status updated.', $inquiry);
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();
        Activity::log('inquiry.deleted', 'Deleted inquiry from '.$inquiry->name.' ('.$inquiry->email.')', 'inquiry', $inquiry->id);

        return $this->ok('admin.inquiries.index', 'Inquiry deleted.');
    }
}
