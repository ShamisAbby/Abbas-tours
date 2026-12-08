@extends('admin.layout')

@section('content')
@php use App\Models\Inquiry as InquiryController; @endphp
<nav class="tabs">
  <a href="{!! url('admin/inquiries' . ($type ? '?type=' . $type : '')) !!}" class="{!! $status === '' ? 'is-active' : '' !!}">All <span class="count">{!! array_sum($counts) !!}</span></a>
  @foreach (InquiryController::STATUSES as $k => $l)<a href="{!! url('admin/inquiries?status=' . $k . ($type ? '&type=' . $type : '')) !!}" class="{!! $status === $k ? 'is-active' : '' !!}">{{ $l }} <span class="count">{!! (int) ($counts[$k] ?? 0) !!}</span></a>@endforeach
</nav>
<form class="filters" method="get">
  @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
  <div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ request()->query('q') }}" placeholder="Name, email, message…"></div>
  <div class="field"><label>Type</label><select name="type"><option value="">All types</option><option value="contact"{!! $type === 'contact' ? ' selected' : '' !!}>Contact messages</option><option value="quote"{!! $type === 'quote' ? ' selected' : '' !!}>Quote requests</option></select></div>
  <div class="field"><label>From</label><input type="date" name="from" value="{{ request()->query('from') }}"></div>
  <div class="field"><label>To</label><input type="date" name="to" value="{{ request()->query('to') }}"></div>
  <div class="field"><button class="btn btn-primary">{!! icon('search', 'icon icon-sm') !!} Filter</button></div>
</form>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <div class="table-wrap"><table class="table table-stack">
    <thead><tr><th>From</th><th>Type</th><th>Subject / interest</th><th>Travel</th><th>Status</th><th>Received</th></tr></thead>
    <tbody>@foreach ($rows as $i)
      <tr class="{!! $i['status'] === 'new' ? 'is-unread' : '' !!}">
        <td data-label="From"><a class="row-link" href="{!! url('admin/inquiries/' . $i['id']) !!}">{{ $i['name'] }}</a><span class="sub">{{ $i['email'] }}</span></td>
        <td data-label="Type">{!! $i['type'] === 'quote' ? pill('scheduled', 'Quote') : pill('draft', 'Contact') !!}</td>
        <td data-label="Subject">{{ str_limit($i['type'] === 'quote' ? $i['tour_interest'] : ($i['subject'] ?: $i['message']), 60) }}</td>
        <td data-label="Travel" class="nowrap">{!! $i['travel_date'] ? e(en_date($i['travel_date'])) : '—' !!}{!! $i['people'] ? ' · ' . (int) $i['people'] . ' pax' : '' !!}</td>
        <td data-label="Status">{!! pill($i['status']) !!}</td>
        <td data-label="Received" class="nowrap muted">{{ en_date($i['created_at'], true) }}</td>
      </tr>
    @endforeach</tbody>
  </table></div>
  {{ $rows->links('admin.partials.pagination') }}
  @else<div class="empty">{!! icon('inbox') !!}<p>No inquiries found.</p></div>@endif
</div>
@endsection
