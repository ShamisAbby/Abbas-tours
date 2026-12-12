@extends('admin.layout')

@section('content')
@php use App\Models\Booking as Bookings; @endphp
@php
$tabs = ['' => ['All', array_sum($counts)], 'pending' => ['Pending', $counts['received'] + $counts['under_review']]];
foreach (Bookings::STATUSES as $k => $l) {
    $tabs[$k] = [$l['en'], $counts[$k]];
};
@endphp
<nav class="tabs">
  @foreach ($tabs as $k => [$label, $n])<a href="{!! url('admin/bookings' . ($k ? '?status=' . $k : '')) !!}" class="{!! $status === $k ? 'is-active' : '' !!}">{{ $label }} <span class="count">{!! (int) $n !!}</span></a>@endforeach
</nav>
<form class="filters collapsible" method="get" x-data="{ open: {!! request()->hasAny(['tour','date_field','from','to','sort']) ? 'true' : 'false' !!} }" :class="{ 'is-open': open }">
  @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
  <div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ request()->query('q') }}" placeholder="Reference, name, email, phone, tour…"></div>
  <div class="field field-toggle"><button type="button" class="btn btn-light" @click="open = !open" :aria-expanded="open">{!! icon('settings', 'icon icon-sm') !!} More filters</button></div>
  <div class="field"><label>Tour</label><select name="tour"><option value="">All tours</option>@foreach ($tours as $t)<option value="{!! (int) $t['id'] !!}"{!! (int) request()->query('tour') === (int) $t['id'] ? ' selected' : '' !!}>{{ str_limit($t['title'], 40) }}</option>@endforeach</select></div>
  <div class="field"><label>Date</label><select name="date_field"><option value="travel">Travel date</option><option value="created"{!! request()->query('date_field') === 'created' ? ' selected' : '' !!}>Request date</option></select></div>
  <div class="field"><label>From</label><input type="date" name="from" value="{{ request()->query('from') }}"></div>
  <div class="field"><label>To</label><input type="date" name="to" value="{{ request()->query('to') }}"></div>
  <div class="field"><label>Sort</label><select name="sort"><option value="">Newest first</option><option value="oldest"{!! request()->query('sort') === 'oldest' ? ' selected' : '' !!}>Oldest first</option><option value="travel"{!! request()->query('sort') === 'travel' ? ' selected' : '' !!}>Travel date</option></select></div>
  <div class="field field-submit"><button class="btn btn-primary">{!! icon('search', 'icon icon-sm') !!} Filter</button></div>
</form>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <div class="table-wrap"><table class="table table-stack table-bookings">
    <thead><tr><th>Reference</th><th>Customer</th><th>Experience</th><th>Travel date</th><th>Pax</th><th>Estimate</th><th>Status</th><th>Requested</th></tr></thead>
    <tbody>
    @foreach ($rows as $b)
      <tr class="{!! $b['status'] === 'received' ? 'is-unread' : '' !!}">
        <td data-label="Reference"><a class="row-link" href="{!! url('admin/bookings/' . $b['id']) !!}">{{ $b['reference'] }}</a></td>
        <td data-label="Customer">{{ $b['customer_name'] }}<span class="sub">{{ $b['email'] }}</span></td>
        <td data-label="Experience">{{ str_limit($b['tour_title'], 42) }}</td>
        <td data-label="Travel date" class="nowrap">{{ en_date($b['travel_date']) }}</td>
        <td data-label="Pax">{!! (int) $b['participants'] !!}</td>
        <td data-label="Estimate" class="nowrap">{!! $b['estimated_total'] !== null ? e(money_en($b['estimated_total'])) : '<span class="muted">On request</span>' !!}</td>
        <td data-label="Status">{!! pill($b['status'], Bookings::label($b['status'], 'en')) !!}</td>
        <td data-label="Requested" class="nowrap muted">{{ en_date($b['created_at'], true) }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
  {{ $rows->links('admin.partials.pagination') }}
  @else<div class="empty">{!! icon('calendar') !!}<p>No bookings match these filters.</p></div>@endif
</div>
@endsection
