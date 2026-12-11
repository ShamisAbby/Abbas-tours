@extends('admin.layout')

@section('content')
@php use App\Models\Subscriber; @endphp
<nav class="tabs">
  <a href="{!! url('admin/newsletter') !!}" class="{!! $status === '' ? 'is-active' : '' !!}">All <span class="count">{!! array_sum($counts) !!}</span></a>
  @foreach (Subscriber::STATUSES as $k => $l)<a href="{!! url('admin/newsletter?status=' . $k) !!}" class="{!! $status === $k ? 'is-active' : '' !!}">{{ $l }} <span class="count">{!! (int) ($counts[$k] ?? 0) !!}</span></a>@endforeach
</nav>
<form class="filters" method="get">
  @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
  <div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ request()->query('q') }}" placeholder="Email address…"></div>
  <div class="field"><button class="btn btn-primary">{!! icon('search', 'icon icon-sm') !!} Filter</button></div>
  <div class="field"><a class="btn btn-ghost" href="{!! url('admin/newsletter/export') !!}">{!! icon('download', 'icon icon-sm') !!} Export confirmed (CSV)</a></div>
</form>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <div class="table-wrap"><table class="table table-stack">
    <thead><tr><th>Email</th><th>Status</th><th>Source</th><th>Signed up</th><th>Confirmed</th><th></th></tr></thead>
    <tbody>@foreach ($rows as $s)
      <tr>
        <td data-label="Email">{{ $s['email'] }}</td>
        <td data-label="Status">{!! pill($s['status'] === 'unsubscribed' ? 'closed' : $s['status'], Subscriber::STATUSES[$s['status']] ?? $s['status']) !!}</td>
        <td data-label="Source" class="muted">{{ $s['source'] ?: '—' }}</td>
        <td data-label="Signed up" class="nowrap muted">{{ en_date($s['created_at'], true) }}</td>
        <td data-label="Confirmed" class="nowrap muted">{!! $s['confirmed_at'] ? e(en_date($s['confirmed_at'], true)) : '—' !!}</td>
        <td class="nowrap"><form method="post" action="{!! url('admin/newsletter/' . $s['id'] . '/delete') !!}" data-confirm="Delete {{ $s['email'] }} permanently?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger" title="Delete">{!! icon('trash', 'icon icon-sm') !!}</button></form></td>
      </tr>
    @endforeach</tbody>
  </table></div>
  {{ $rows->links('admin.partials.pagination') }}
  @else<div class="empty">{!! icon('mail') !!}<p>No subscribers yet.</p></div>@endif
</div>
@endsection
