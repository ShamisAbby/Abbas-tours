@extends('admin.layout')

@section('head')
<link rel="stylesheet" href="{!! vasset('vendor/jsvectormap.min.css') !!}">
@endsection

@section('scripts')
<script src="{!! vasset('vendor/chart.min.js') !!}"></script>
<script src="{!! vasset('vendor/jsvectormap.min.js') !!}"></script>
<script src="{!! vasset('vendor/jsvectormap-world.js') !!}"></script>
<script src="{!! vasset('js/admin-charts.js') !!}"></script>
<script>
  adminCharts.traffic('trafficChart', {!! json_encode(array_keys($series)) !!}, {!! json_encode(array_column($series, 'visitors')) !!}, {!! json_encode(array_column($series, 'views')) !!});
  adminCharts.map('worldMap', {!! json_encode(array_column(array_filter($countries, fn ($c) => $c['country']), 'visitors', 'country')) !!});
</script>
@endsection

@section('content')
@php use App\Models\Booking as Bookings; @endphp
@if ($missing)
<div class="card setup" style="margin-bottom:18px">
  <div class="card-head"><h2>Finish setting up the website</h2><a class="btn btn-primary btn-sm" href="{!! url('admin/settings') !!}">Open settings</a></div>
  <p class="muted mb-0">These details are still empty. Public pages and emails show placeholders until they are filled in:</p>
  <ul>@foreach ($missing as $label)<li>{{ $label }}</li>@endforeach</ul>
</div>
@endif
@if ($failedEmails && admin_can('email_logs'))<div class="alert is-error">{!! icon('mail') !!}<span>{!! $failedEmails !!} email(s) failed in the last 7 days. <a href="{!! url('admin/email-logs?status=failed') !!}">Review email logs</a></span></div>@endif
@if ($unverifiedTours && admin_can('tours'))<div class="alert is-warning">{!! icon('info') !!}<span>{!! $unverifiedTours !!} tour(s) are not verified yet and stay hidden from the website. <a href="{!! url('admin/tours?filter=unverified') !!}">Review tours</a></span></div>@endif

<div class="grid grid-4">
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('calendar') !!}</span><span class="stat-label">Total booking requests</span><span class="stat-value">{!! $totalBookings !!}</span><span class="stat-sub">{!! $counts['confirmed'] !!} confirmed · {!! $counts['completed'] !!} completed</span></div>
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('clock') !!}</span><span class="stat-label">Pending requests</span><a href="{!! url('admin/bookings?status=pending') !!}" class="stat-value">{!! $pendingBookings !!}</a><span class="stat-sub">Waiting for your review</span></div>
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('route') !!}</span><span class="stat-label">Upcoming trips</span><span class="stat-value">{!! $upcomingCount !!}</span><span class="stat-sub">Confirmed, from today</span></div>
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('inbox') !!}</span><span class="stat-label">New messages</span><a href="{!! url('admin/inquiries?status=new') !!}" class="stat-value">{!! $newMessages !!}</a><span class="stat-sub">Contact & quote requests</span></div>
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('compass') !!}</span><span class="stat-label">Published tours</span><span class="stat-value">{!! $publishedTours !!}</span><span class="stat-sub">Verified & live</span></div>
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('book') !!}</span><span class="stat-label">Published blog posts</span><span class="stat-value">{!! $publishedPosts !!}</span><span class="stat-sub">&nbsp;</span></div>
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('users') !!}</span><span class="stat-label">Website visitors</span><span class="stat-value">{!! number_format($visitors30) !!}</span><span class="stat-sub">Last 30 days · {!! $visitorsToday !!} today</span></div>
  <div class="card stat stat-card"><span class="icon-wrap">{!! icon('activity') !!}</span><span class="stat-label">Online now</span><span class="stat-value">{!! $online !!}</span><span class="stat-sub">Active in the last 5 minutes</span></div>
</div>

<div class="grid grid-2" style="margin-top:18px">
  <div class="card">
    <div class="card-head"><h2>Pending bookings</h2><a class="btn btn-light btn-sm" href="{!! url('admin/bookings?status=pending') !!}">View all</a></div>
    @if ($pending->isNotEmpty())<ul class="list">@foreach ($pending as $b)
      <li><div class="grow"><a class="title" href="{!! url('admin/bookings/' . $b['id']) !!}">{{ $b['customer_name'] }} · {{ $b['tour_title'] }}</a><span class="meta">{{ $b['reference'] }} · {{ en_date($b['travel_date']) }} · {!! (int) $b['participants'] !!} pax</span></div>{!! pill($b['status'], Bookings::label($b['status'], 'en')) !!}</li>
    @endforeach</ul>@else<p class="empty">{!! icon('check') !!}No pending booking requests.</p>@endif
  </div>
  <div class="card">
    <div class="card-head"><h2>Upcoming trips</h2><a class="btn btn-light btn-sm" href="{!! url('admin/bookings?status=confirmed') !!}">View all</a></div>
    @if ($upcoming->isNotEmpty())<ul class="list">@foreach ($upcoming as $b)
      <li><div class="grow"><a class="title" href="{!! url('admin/bookings/' . $b['id']) !!}">{{ $b['tour_title'] }}</a><span class="meta">{{ $b['customer_name'] }} · {!! (int) $b['participants'] !!} pax</span></div><strong class="nowrap">{{ en_date($b['travel_date']) }}</strong></li>
    @endforeach</ul>@else<p class="empty">{!! icon('calendar') !!}No confirmed upcoming trips.</p>@endif
  </div>
</div>

<div class="grid grid-2" style="margin-top:18px">
  <div class="card">
    <div class="card-head"><h2>Website traffic · last 14 days</h2>@if (admin_can('analytics'))<a class="btn btn-light btn-sm" href="{!! url('admin/analytics') !!}">Analytics</a>@endif</div>
    <div class="chart-box"><canvas id="trafficChart"></canvas></div>
  </div>
  <div class="card">
    <div class="card-head"><h2>Visitors by location · 30 days</h2><span class="muted small">Approximate</span></div>
    <div id="worldMap" class="map-box"></div>
  </div>
</div>

<div class="grid grid-2" style="margin-top:18px">
  <div class="card">
    <div class="card-head"><h2>Latest inquiries</h2>@if (admin_can('inquiries'))<a class="btn btn-light btn-sm" href="{!! url('admin/inquiries') !!}">Inbox</a>@endif</div>
    @if ($inquiries->isNotEmpty())<ul class="list">@foreach ($inquiries as $i)
      <li><div class="grow"><a class="title" href="{!! url('admin/inquiries/' . $i['id']) !!}">{{ $i['name'] }} – {{ $i['type'] === 'quote' ? 'Quote: ' . $i['tour_interest'] : ($i['subject'] ?: str_limit($i['message'], 50)) }}</a><span class="meta">{{ en_date($i['created_at'], true) }}</span></div>{!! pill($i['status']) !!}</li>
    @endforeach</ul>@else<p class="empty">{!! icon('inbox') !!}No messages yet.</p>@endif
  </div>
  <div class="card">
    <div class="card-head"><h2>Visitors by country</h2></div>
    @if ($countries)
    @php $max = max(array_column($countries, 'visitors')) ?: 1; @endphp
    <div class="bar-list">@foreach (array_slice($countries, 0, 8) as $c)<div class="bar-row"><span>{{ $c['name'] }}</span><strong>{!! (int) $c['visitors'] !!}</strong><div class="bar"><span style="width:{!! round($c['visitors'] / $max * 100) !!}%"></span></div></div>@endforeach</div>
    <p class="muted small" style="margin-top:12px">Countries are estimated from the browser time zone (no IP geolocation, no cookies) and may be inaccurate.</p>
    @else<p class="empty">{!! icon('globe') !!}No visitor data yet.</p>@endif
  </div>
</div>

@if (admin_can('activity'))
<div class="card" style="margin-top:18px">
  <div class="card-head"><h2>Recent activity</h2><a class="btn btn-light btn-sm" href="{!! url('admin/activity') !!}">Activity log</a></div>
  @if ($activity->isNotEmpty())<ul class="list">@foreach ($activity as $a)<li><div class="grow"><span class="title">{{ $a['description'] ?: $a['action'] }}</span><span class="meta">{{ $a['admin_name'] ?? 'System' }} · {{ $a['action'] }}</span></div><span class="muted small nowrap">{{ en_date($a['created_at'], true) }}</span></li>@endforeach</ul>@else<p class="empty">No activity yet.</p>@endif
</div>
@endif
@endsection
