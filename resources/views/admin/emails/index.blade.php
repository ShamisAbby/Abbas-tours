@extends('admin.layout')

@section('content')
@php use App\Http\Controllers\Admin\EmailLogController; @endphp
@php
$q = request();
@endphp
<form class="filters" method="get">
  <div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ $q->query('q') }}" placeholder="Recipient or subject"></div>
  <div class="field"><label>Type</label><select name="type"><option value="">All types</option>@foreach (EmailLogController::TYPES as $k => $l)<option value="{!! $k !!}"{!! $q->query('type') === $k ? ' selected' : '' !!}>{{ $l }}</option>@endforeach</select></div>
  <div class="field"><label>Status</label><select name="status"><option value="">All</option>@foreach (['sent' => 'Sent', 'failed' => 'Failed', 'logged' => 'Logged (dev)', 'queued' => 'Queued'] as $k => $l)<option value="{!! $k !!}"{!! $q->query('status') === $k ? ' selected' : '' !!}>{!! $l !!}</option>@endforeach</select></div>
  <div class="field"><label>From</label><input type="date" name="from" value="{{ $q->query('from') }}"></div>
  <div class="field"><label>To</label><input type="date" name="to" value="{{ $q->query('to') }}"></div>
  <div class="field"><button class="btn btn-primary">Filter</button></div>
</form>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <div class="table-wrap"><table class="table table-stack">
    <thead><tr><th>Date & time</th><th>Recipient</th><th>Type</th><th>Subject</th><th>Status</th></tr></thead>
    <tbody>@foreach ($rows as $m)
      <tr>
        <td data-label="Date" class="nowrap">{{ en_date($m['created_at'], true) }}</td>
        <td data-label="Recipient">{{ $m['recipient'] }}@if ($m['related_type'] === 'booking' && admin_can('bookings'))<span class="sub"><a href="{!! url('admin/bookings/' . (int) $m['related_id']) !!}">booking</a></span>@elseif ($m['related_type'] === 'inquiry' && admin_can('inquiries'))<span class="sub"><a href="{!! url('admin/inquiries/' . (int) $m['related_id']) !!}">inquiry</a></span>@endif</td>
        <td data-label="Type">{{ EmailLogController::TYPES[$m['type']] ?? $m['type'] }}</td>
        <td data-label="Subject">{{ $m['subject'] }}@if ($m['error'])<span class="sub" style="color:var(--bad)">{{ $m['error'] }}</span>@endif</td>
        <td data-label="Status">{!! pill($m['status']) !!}</td>
      </tr>
    @endforeach</tbody>
  </table></div>
  {{ $rows->links('admin.partials.pagination') }}
  @else<div class="empty">{!! icon('mail') !!}<p>No emails match these filters.</p></div>@endif
</div>
@endsection
