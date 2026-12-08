@extends('admin.layout')

@section('actions')
@if (in_array($b['status'], ['confirmed', 'completed'], true))<a class="btn btn-light btn-sm" href="{!! url('admin/bookings/' . $b['id'] . '/pdf') !!}" target="_blank">{!! icon('download', 'icon icon-sm') !!} PDF</a>@endif
@endsection

@section('content')
@php use App\Models\Booking as Bookings; @endphp
@php
$opts = json_list($b['options']);
$tour = $b->tour;
$messages = $b->messages;
$history = $b->history->sortByDesc('id');
$breakdown = json_list($b['price_breakdown']);
$next = Bookings::TRANSITIONS[$b['status']] ?? [];
$canConfirm = in_array('confirmed', $next, true);
@endphp

<div class="split">
  <div>
    <div class="card">
      <div class="card-head"><h2>{{ $b['tour_title'] }}</h2>{!! pill($b['status'], Bookings::label($b['status'], 'en')) !!}</div>
      <dl class="kv">
        <dt>Reference</dt><dd>{{ $b['reference'] }}</dd>
        <dt>Travel date</dt><dd>{{ $b->travel_date->format('l, d F Y') }}{!! $b->travel_date->lt(today()) ? ' <span class="pill">past</span>' : '' !!}</dd>
        <dt>Participants</dt><dd>{!! (int) $b['participants'] !!}</dd>
        <dt>Options</dt><dd>{!! $opts ? e(implode(', ', array_map(fn ($o) => $o['name'] . ' (' . money_en($o['total']) . ')', $opts))) : 'None' !!}</dd>
        <dt>Requirements</dt><dd>{!! $b['requirements'] ? nl2br(e($b['requirements'])) : '<span class="muted">—</span>' !!}</dd>
        <dt>Tour</dt><dd>{!! $tour ? '<a href="' . url('admin/tours/' . $tour['id'] . '/edit') . '">' . e($tour['title']) . '</a>' : '<span class="muted">Tour deleted</span>' !!}</dd>
        <dt>Requested</dt><dd>{{ en_date($b['created_at'], true) }}</dd>
        @if ($b['confirmed_at'])<dt>Confirmed</dt><dd>{{ en_date($b['confirmed_at'], true) }} by {{ $b->confirmer?->name ?? '—' }}</dd>@endif
      </dl>
    </div>

    <div class="card">
      <div class="card-head"><h2>Price</h2></div>
      <dl class="kv">
        @if (!empty($breakdown['per_person']))<dt>Rate per person</dt><dd>{{ money_en($breakdown['per_person']) }}@if (!empty($breakdown['tier'])) <span class="muted small">(group tier {!! (int) $breakdown['tier']['min_people'] !!}{!! $breakdown['tier']['max_people'] === null ? '+' : '–' . (int) $breakdown['tier']['max_people'] !!}, {!! ($breakdown['tier_type'] ?? '') === 'per_group' ? 'group price' : 'per person' !!})</span>@endif</dd>@endif
        <dt>Base</dt><dd>{!! $b['base_total'] !== null ? e(money_en($b['base_total'])) : '<span class="muted">On request</span>' !!}</dd>
        <dt>Options</dt><dd>{{ money_en($b['options_total']) }}</dd>
        <dt>{!! in_array($b['status'], ['confirmed', 'completed'], true) ? 'Confirmed total' : 'Estimated total' !!}</dt><dd><strong>{!! $b['estimated_total'] !== null ? e(money_en($b['estimated_total'])) : 'Price on request' !!}</strong></dd>
      </dl>
    </div>

    <div class="card">
      <div class="card-head"><h2>Customer</h2></div>
      <dl class="kv">
        <dt>Name</dt><dd>{{ $b['customer_name'] }}</dd>
        <dt>Email</dt><dd><a href="mailto:{{ $b['email'] }}">{{ $b['email'] }}</a></dd>
        <dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^+\d]/', '', $b['phone']) }}">{{ $b['phone'] }}</a> @if ($wa = 'https://wa.me/' . preg_replace('/\D/', '', $b['phone']))<a class="small" href="{{ $wa }}" target="_blank" rel="noopener">WhatsApp</a>@endif</dd>
        <dt>Country</dt><dd>{{ $b['country'] }}</dd>
        <dt>Special requests</dt><dd>{!! $b['special_requests'] ? nl2br(e($b['special_requests'])) : '<span class="muted">—</span>' !!}</dd>
        <dt>Tracking link</dt><dd><a href="{{ $trackingUrl }}" target="_blank" rel="noopener" class="small">Open customer status page</a></dd>
      </dl>
    </div>

    <div class="card" x-data="{ open: false }">
      <div class="card-head"><h2>Messages to the customer</h2><button type="button" class="btn btn-light btn-sm" @click="open = !open">{!! icon('send', 'icon icon-sm') !!} New message</button></div>
      <form method="post" action="{!! url('admin/bookings/' . $b['id'] . '/message') !!}" x-show="open" x-cloak>
        @csrf
        {!! f_text('subject', 'Subject (sent in German to the customer)', 'Ihre Buchung ' . $b['reference']) !!}
        {!! f_textarea('body', 'Message', '', 6, 'Write in German – the email greets the customer and adds your company signature.') !!}
        <label class="check"><input type="checkbox" name="include_link" value="1" checked> Include the booking status link</label>
        <div class="form-actions"><button class="btn btn-primary">{!! icon('send', 'icon icon-sm') !!} Send email</button></div>
      </form>
      @if ($messages->isNotEmpty())<ul class="list">@foreach ($messages as $m)<li><div class="grow"><strong>{{ $m['subject'] }}</strong><div class="message-box small" style="margin-top:6px">{{ $m['body'] }}</div><span class="meta">{{ $m['admin_name'] ?? '—' }} · {{ en_date($m['created_at'], true) }}</span></div></li>@endforeach</ul>@else<p class="muted small">No messages sent yet.</p>@endif
    </div>

    <div class="card card-flush">
      <div class="card-head"><h2>Email history</h2></div>
      @if ($emails->isNotEmpty())<div class="table-wrap"><table class="table"><thead><tr><th>Type</th><th>Subject</th><th>Status</th><th>Sent</th></tr></thead><tbody>
      @foreach ($emails as $em)<tr><td>{{ str_replace('_', ' ', $em['type']) }}<span class="sub">{{ $em['recipient'] }}</span></td><td>{{ $em['subject'] }}@if ($em['error'])<span class="sub" style="color:var(--bad)">{{ $em['error'] }}</span>@endif</td><td>{!! pill($em['status']) !!}</td><td class="nowrap muted">{{ en_date($em['created_at'], true) }}</td></tr>@endforeach
      </tbody></table></div>@else<p class="muted small" style="padding:0 20px 20px">No emails recorded.</p>@endif
    </div>
  </div>

  <aside>
    <div class="card">
      <h2 class="card-title" style="margin-bottom:12px">Actions</h2>
      @if ($canConfirm)
      <form method="post" action="{!! url('admin/bookings/' . $b['id'] . '/status') !!}" data-confirm="This confirms the booking, generates the PDF and emails it to {{ $b['email'] }}." data-confirm-title="Confirm this booking?" data-confirm-label="Confirm & send PDF" data-confirm-tone="primary">
        @csrf<input type="hidden" name="to" value="confirmed">
        @if ($b['estimated_total'] === null){!! f_text('final_total', 'Final price (EUR)', '', ['type' => 'number', 'step' => '0.01', 'min' => '0'], 'Price on request — enter the agreed total') !!}
        @else<details class="small" style="margin-bottom:10px"><summary>Adjust final price</summary>{!! f_text('final_total', 'Final total (EUR)', '', ['type' => 'number', 'step' => '0.01', 'min' => '0', 'placeholder' => (string) $b['estimated_total']], 'Leave empty to keep the estimate') !!}</details>@endif
        {!! f_textarea('note', 'Internal note (optional)', '', 2) !!}
        <button class="btn btn-success" style="width:100%">{!! icon('check', 'icon icon-sm') !!} Confirm booking</button>
      </form>
      <hr class="divider">
      @endif
      @if (in_array('under_review', $next, true))
      <form method="post" action="{!! url('admin/bookings/' . $b['id'] . '/status') !!}">@csrf<input type="hidden" name="to" value="under_review"><button class="btn btn-light" style="width:100%;margin-bottom:8px">Mark as under review</button></form>
      @endif
      @if (in_array('completed', $next, true))
      <form method="post" action="{!! url('admin/bookings/' . $b['id'] . '/status') !!}" data-confirm="Mark this trip as completed?" data-confirm-tone="primary" data-confirm-label="Mark completed">@csrf<input type="hidden" name="to" value="completed"><button class="btn btn-light" style="width:100%;margin-bottom:8px">Mark as completed</button></form>
      @endif
      @foreach (array_intersect_key(['rejected' => ['Reject request', 'Reject this booking request?'], 'cancelled' => ['Cancel booking', 'Cancel this booking?']], array_flip($next)) as $st => [$lbl, $q])
      <details style="margin-top:8px"><summary class="btn btn-light" style="width:100%;list-style:none">{{ $lbl }}</summary>
        <form method="post" action="{!! url('admin/bookings/' . $b['id'] . '/status') !!}" data-confirm="{{ $q }} The status is changed immediately." data-confirm-label="{{ $lbl }}" style="margin-top:10px">
          @csrf<input type="hidden" name="to" value="{!! $st !!}">
          {!! f_textarea('note', 'Reason (included in the customer email, German)', '', 3) !!}
          <label class="check"><input type="checkbox" name="notify" value="1" checked> Email the customer</label>
          <button class="btn btn-danger" style="width:100%">{{ $lbl }}</button>
        </form>
      </details>
      @endforeach
      @if (in_array($b['status'], ['confirmed', 'completed'], true))
      <form method="post" action="{!! url('admin/bookings/' . $b['id'] . '/resend') !!}" data-confirm="Send the PDF confirmation again to {{ $b['email'] }}?" data-confirm-tone="primary" data-confirm-label="Resend" style="margin-top:8px">@csrf<button class="btn btn-light" style="width:100%">{!! icon('mail', 'icon icon-sm') !!} Resend PDF confirmation</button></form>
      @endif
      @if (!$next && !in_array($b['status'], ['confirmed', 'completed'], true))<p class="muted small mb-0">No further status changes are possible.</p>@endif
    </div>

    <div class="card">
      <h2 class="card-title" style="margin-bottom:12px">Status history</h2>
      <ul class="timeline">@foreach ($history as $h)<li><strong>{{ Bookings::label($h['to_status'], 'en') }}</strong><small>{{ en_date($h['created_at'], true) }} · {{ $h['admin_name'] ?? 'Website' }}</small>@if ($h['note'])<small>{{ $h['note'] }}</small>@endif</li>@endforeach</ul>
    </div>

    <form class="card" method="post" action="{!! url('admin/bookings/' . $b['id'] . '/notes') !!}">
      @csrf
      {!! f_textarea('internal_notes', 'Internal notes (never shown to the customer)', $b['internal_notes'], 4) !!}
      <button class="btn btn-light btn-sm">Save notes</button>
    </form>
  </aside>
</div>
@endsection
