@extends('admin.layout')

@section('content')
@php use App\Models\Inquiry as InquiryController; @endphp
@php
$isQuote = $i['type'] === 'quote';
$replies = $i->replies->sortByDesc('id');
$openedBy = $i->opener?->name;
@endphp
<div class="split">
  <div>
    <div class="card">
      <div class="card-head"><h2>{!! $isQuote ? 'Quote request' : 'Contact message' !!}</h2>{!! pill($i['status']) !!}</div>
      <dl class="kv">
        <dt>Name</dt><dd>{{ $i['name'] }}</dd>
        <dt>Email</dt><dd><a href="mailto:{{ $i['email'] }}">{{ $i['email'] }}</a></dd>
        <dt>Phone</dt><dd>{!! $i['phone'] ? '<a href="tel:' . e(preg_replace('/[^+\d]/', '', $i['phone'])) . '">' . e($i['phone']) . '</a> · <a class="small" target="_blank" rel="noopener" href="https://wa.me/' . e(preg_replace('/\D/', '', $i['phone'])) . '">WhatsApp</a>' : '—' !!}</dd>
        @if ($isQuote)
        <dt>Tour / destination</dt><dd>{{ $i['tour_interest'] }}</dd>
        <dt>Travel date</dt><dd>{!! $i['travel_date'] ? e(en_date($i['travel_date'])) : 'Not specified' !!}</dd>
        <dt>People</dt><dd>{!! (int) $i['people'] !!}</dd>
        @else<dt>Subject</dt><dd>{{ $i['subject'] ?: '—' }}</dd>@endif
        <dt>Received</dt><dd>{{ en_date($i['created_at'], true) }}</dd>
        @if ($i['opened_at'])<dt>Opened</dt><dd>{{ en_date($i['opened_at'], true) }}{!! $openedBy ? ' by ' . e($openedBy) : '' !!}</dd>@endif
        @if ($i['source_url'])<dt>Sent from page</dt><dd class="small">{{ $i['source_url'] }}</dd>@endif
      </dl>
      @if ($i['message'])<h3 class="section-title" style="margin-top:18px">Message</h3><div class="message-box">{{ $i['message'] }}</div>@endif
    </div>

    <form class="card" method="post" action="{!! url('admin/inquiries/' . $i['id'] . '/reply') !!}">
      @csrf
      <div class="card-head"><h2>Reply by email</h2></div>
      {!! f_text('subject', 'Subject', $isQuote ? 'Ihr Angebot: ' . $i['tour_interest'] : 'Re: ' . ($i['subject'] ?: 'Ihre Anfrage')) !!}
      {!! f_textarea('body', 'Message (German)', '', 8, 'The email adds a greeting and your company signature automatically. Replies from the customer go to your company email.') !!}
      <div class="form-actions"><button class="btn btn-primary">{!! icon('send', 'icon icon-sm') !!} Send reply</button></div>
    </form>

    @if ($replies->isNotEmpty())
    <div class="card">
      <div class="card-head"><h2>Replies sent</h2></div>
      <ul class="list">@foreach ($replies as $rep)<li><div class="grow"><strong>{{ $rep['subject'] }}</strong> {!! $rep['email_status'] ? pill($rep['email_status']) : '' !!}<div class="message-box small" style="margin-top:6px">{{ $rep['body'] }}</div><span class="meta">{{ $rep['admin_name'] ?? '—' }} · {{ en_date($rep['created_at'], true) }}{!! $rep['email_error'] ? ' · ' . e($rep['email_error']) : '' !!}</span></div></li>@endforeach</ul>
    </div>
    @endif
  </div>
  <aside>
    <form class="card" method="post" action="{!! url('admin/inquiries/' . $i['id'] . '/status') !!}">
      @csrf
      {!! f_select('status', 'Status', InquiryController::STATUSES, $i['status']) !!}
      <button class="btn btn-light btn-sm">Update status</button>
    </form>
    @if ($isQuote && admin_can('bookings'))
    <div class="card"><p class="small muted mb-0">Tip: once the customer agrees, ask them to submit a booking request on the website (or send them the tour link) so the booking can be confirmed with a PDF.</p></div>
    @endif
    <form class="card" method="post" action="{!! url('admin/inquiries/' . $i['id'] . '/delete') !!}" data-confirm="This permanently deletes the message from {{ $i['name'] }}." data-confirm-title="Delete inquiry?" data-confirm-label="Delete">
      @csrf<button class="btn btn-danger btn-sm">{!! icon('trash', 'icon icon-sm') !!} Delete inquiry</button>
    </form>
  </aside>
</div>
@endsection
