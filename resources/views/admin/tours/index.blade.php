@extends('admin.layout')

@section('actions')
<a class="btn btn-primary btn-sm" href="{!! url('admin/tours/create') !!}"> {!! icon('plus', 'icon icon-sm') !!}<span class="btn-label"> New tour</span></a>
@endsection

@section('content')
<nav class="tabs">
  @foreach (['' => 'All', 'published' => 'Live on website', 'draft' => 'Drafts', 'unverified' => 'Needs verification', 'featured' => 'Featured'] as $k => $l)<a href="{!! url('admin/tours' . ($k ? '?filter=' . $k : '')) !!}" class="{!! $filter === $k ? 'is-active' : '' !!}">{!! $l !!}<span class="count">{!! (int) ($counts[$k] ?? 0) !!}</span></a>@endforeach
</nav>
<form class="filters collapsible" method="get" x-data="{ open: {!! request()->hasAny(['type','category']) ? 'true' : 'false' !!} }" :class="{ 'is-open': open }">
  @if ($filter)<input type="hidden" name="filter" value="{{ $filter }}">@endif
  <div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ request()->query('q') }}" placeholder="Title or URL…"></div>
  <div class="field field-toggle"><button type="button" class="btn btn-light" @click="open = !open" :aria-expanded="open">{!! icon('settings', 'icon icon-sm') !!} More filters</button></div>
  <div class="field"><label>Type</label><select name="type"><option value="">All</option><option value="excursion"{!! request()->query('type') === 'excursion' ? ' selected' : '' !!}>Excursions</option><option value="safari"{!! request()->query('type') === 'safari' ? ' selected' : '' !!}>Safaris</option></select></div>
  <div class="field"><label>Category</label><select name="category"><option value="">All</option>@foreach ($categories as $c)<option value="{!! (int) $c['id'] !!}"{!! (int) request()->query('category') === (int) $c['id'] ? ' selected' : '' !!}>{{ $c['name'] }}</option>@endforeach</select></div>
  <div class="field field-submit"><button class="btn btn-primary">{!! icon('search', 'icon icon-sm') !!} Filter</button></div>
</form>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <div class="table-wrap"><table class="table table-stack table-tours">
    <thead><tr><th></th><th>Tour</th><th>Category</th><th>Price</th><th>Verification</th><th>Status</th><th>Views</th><th></th></tr></thead>
    <tbody>@foreach ($rows as $t) @php $public = $t->isPublic(); @endphp
      <tr>
        <td class="td-thumb"><img class="thumb" src="{{ media_variant($t['image'], 'thumb') }}" alt=""></td>
        <td data-label="Tour"><a class="row-link" href="{!! url('admin/tours/' . $t['id'] . '/edit') !!}">{{ $t['title'] }}</a><span class="sub">{!! $t['tour_type'] === 'safari' ? 'Safari' : 'Excursion' !!} · /touren/{{ $t['slug'] }}{!! $t['is_featured'] ? ' · ★ featured' : '' !!}</span></td>
        <td data-label="Category">{{ $t['category_name'] ?: '—' }}</td>
        <td data-label="Price" class="nowrap">{!! match ($t['pricing_mode']) { 'per_person' => e(money_en($t['base_price'])) . ' p.p.', 'group_tiers' => (int) $t['tier_count'] ? (int) $t['tier_count'] . ' group tiers' : '<span style="color:var(--bad)">Tiers missing</span>', default => '<span class="muted">On request</span>' } !!}</td>
        <td data-label="Verification">{!! $t['verified_at'] ? pill('verified', 'Verified') : pill('pending', 'Not verified') !!}</td>
        <td data-label="Status">{!! $public ? pill('published', 'Live') : pill('draft', 'Hidden') !!}</td>
        <td data-label="Views">{!! (int) $t['views'] !!}</td>
        <td class="actions">
          @if ($public)<a class="icon-btn" href="{!! url('touren/' . $t['slug']) !!}" target="_blank" title="View on website">{!! icon('eye', 'icon icon-sm') !!}</a>@endif
          <form method="post" action="{!! url('admin/tours/' . $t['id'] . '/publish') !!}" {!! $t['status'] === 'published' ? 'data-confirm="Unpublish this tour? It will be hidden from the website." data-confirm-label="Unpublish"' : '' !!}>@csrf<button class="icon-btn" title="{!! $t['status'] === 'published' ? 'Unpublish' : 'Publish' !!}">{!! icon($t['status'] === 'published' ? 'x' : 'upload', 'icon icon-sm') !!}</button></form>
          <form method="post" action="{!! url('admin/tours/' . $t['id'] . '/duplicate') !!}" data-confirm="Create a copy of this tour as an unverified draft?" data-confirm-tone="primary" data-confirm-label="Duplicate">@csrf<button class="icon-btn" title="Duplicate">{!! icon('copy', 'icon icon-sm') !!}</button></form>
          <form method="post" action="{!! url('admin/tours/' . $t['id'] . '/delete') !!}" data-confirm="Delete &quot;{{ $t['title'] }}&quot; permanently?{!! $t['booking_count'] ? ' Its ' . (int) $t['booking_count'] . ' booking(s) are kept.' : '' !!}" data-confirm-label="Delete tour">@csrf<button class="icon-btn is-danger" title="Delete">{!! icon('trash', 'icon icon-sm') !!}</button></form>
        </td>
      </tr>
    @endforeach</tbody>
  </table></div>
  {{ $rows->links('admin.partials.pagination') }}
  @else<div class="empty">{!! icon('compass') !!}<p>No tours found.</p><a class="btn btn-primary" href="{!! url('admin/tours/create') !!}"> Create a tour</a></div>@endif
</div>
@endsection
