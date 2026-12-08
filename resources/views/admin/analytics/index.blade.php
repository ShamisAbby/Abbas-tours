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
  adminCharts.traffic('traffic', {!! json_encode(array_keys($report['series'])) !!}, {!! json_encode(array_column($report['series'], 'visitors')) !!}, {!! json_encode(array_column($report['series'], 'views')) !!});
  adminCharts.doughnut('devices', {!! json_encode(array_map('ucfirst', array_column($report['devices'], 'label'))) !!}, {!! json_encode(array_map('intval', array_column($report['devices'], 'n'))) !!});
  adminCharts.map('map', {!! json_encode(array_column(array_filter($report['countries'], fn ($c) => $c['country']), 'visitors', 'country')) !!});
</script>
@endsection

@section('content')
@php
$rp = $report;
$sourceNames = ['direct' => 'Direct / unknown', 'search' => 'Search engines', 'social' => 'Social media', 'referral' => 'Other websites', 'campaign' => 'Campaigns (UTM)', 'email' => 'Email'];
$langNames = ['de' => 'German', 'en' => 'English', 'it' => 'Italian', 'fr' => 'French', 'nl' => 'Dutch', 'es' => 'Spanish', 'sw' => 'Swahili', 'pl' => 'Polish', 'ar' => 'Arabic', '?' => 'Unknown'];
$bars = function (array $rows, string $labelKey, string $valueKey, array $names = []) {
    if (!$rows) {
        return '<p class="muted small">No data for this period.</p>';
    }
    $max = max(array_column($rows, $valueKey)) ?: 1;
    $h = '<div class="bar-list">';
    foreach ($rows as $row) {
        $l = $names[$row[$labelKey]] ?? ucfirst((string) $row[$labelKey]);
        $h .= '<div class="bar-row"><span>' . e($l) . '</span><strong>' . number_format((int) $row[$valueKey]) . '</strong><div class="bar"><span style="width:' . round($row[$valueKey] / $max * 100) . '%"></span></div></div>';
    }
    return $h . '</div>';
};
@endphp
<form class="filters" method="get" x-data="{ range: '{{ $range }}' }">
  <div class="tabs" style="margin:0;border:0">
    @foreach (['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', '12m' => 'Last 12 months', 'custom' => 'Custom'] as $k => $l)
      <a href="{!! $k === 'custom' ? '#' : url('admin/analytics?range=' . $k) !!}" class="{!! $range === $k ? 'is-active' : '' !!}" {!! $k === 'custom' ? '@click.prevent="range = \'custom\'"' : '' !!}>{!! $l !!}</a>
    @endforeach
  </div>
  <template x-if="range === 'custom'"><div class="btn-row"><input type="hidden" name="range" value="custom"><div class="field"><label>From</label><input type="date" name="from" value="{{ $from }}"></div><div class="field"><label>To</label><input type="date" name="to" value="{{ $to }}"></div><div class="field"><label>&nbsp;</label><button class="btn btn-primary">Apply</button></div></div></template>
</form>

<div class="grid grid-4">
  <div class="card stat"><span class="stat-label">Visitors</span><span class="stat-value">{!! number_format($rp['visitors']) !!}</span><span class="stat-sub">{{ $label }}</span></div>
  <div class="card stat"><span class="stat-label">Page views</span><span class="stat-value">{!! number_format($rp['views']) !!}</span><span class="stat-sub">{!! $rp['pages_per_visit'] !!} pages per visitor</span></div>
  <div class="card stat"><span class="stat-label">Online now</span><span class="stat-value">{!! $online !!}</span><span class="stat-sub">last 5 minutes</span></div>
  <div class="card stat"><span class="stat-label">Bookings in period</span><span class="stat-value">{!! array_sum(array_column($rp['tours'], 'bookings')) !!}</span><span class="stat-sub">for the most viewed tours</span></div>
</div>

<div class="card" style="margin-top:18px"><div class="card-head"><h2>Traffic overview</h2><span class="muted small">{!! $rp['by_month'] ? 'per month' : 'per day' !!}</span></div><div class="chart-box"><canvas id="traffic"></canvas></div></div>

<div class="grid grid-2" style="margin-top:18px">
  <div class="card card-flush">
    <div class="card-head"><h2>Most viewed tours & conversion</h2></div>
    @if ($rp['tours'])<div class="table-wrap"><table class="table"><thead><tr><th>Tour</th><th class="right">Views</th><th class="right">Visitors</th><th class="right">Bookings</th><th class="right">Conversion</th></tr></thead><tbody>
      @foreach ($rp['tours'] as $t)<tr><td>{{ str_limit($t['title'], 40) }}</td><td class="right">{!! (int) $t['views'] !!}</td><td class="right">{!! (int) $t['visitors'] !!}</td><td class="right">{!! (int) $t['bookings'] !!}</td><td class="right"><strong>{!! $t['conversion'] !!}%</strong></td></tr>@endforeach
    </tbody></table></div><p class="muted small" style="padding:0 20px 16px">Conversion = booking requests ÷ unique visitors of the tour page in this period.</p>
    @else<p class="muted small" style="padding:0 20px 20px">No tour views in this period.</p>@endif
  </div>
  <div class="card"><div class="card-head"><h2>Most viewed pages</h2></div>{!! $bars($rp['pages'], 'path', 'views') !!}</div>
</div>

<div class="grid grid-3" style="margin-top:18px">
  <div class="card"><div class="card-head"><h2>Devices</h2></div><div class="chart-box" style="height:200px"><canvas id="devices"></canvas></div></div>
  <div class="card"><div class="card-head"><h2>Traffic sources</h2></div>{!! $bars($rp['sources'], 'label', 'n', $sourceNames) !!}@if ($rp['referrers'])<h3 class="section-title" style="margin-top:16px">Top referring sites</h3>{!! $bars($rp['referrers'], 'label', 'n') !!}@endif</div>
  <div class="card"><div class="card-head"><h2>Browser languages</h2></div>{!! $bars($rp['languages'], 'label', 'n', $langNames) !!}</div>
</div>

<div class="grid grid-2" style="margin-top:18px">
  <div class="card"><div class="card-head"><h2>Visitor locations</h2><span class="muted small">approximate</span></div><div id="map" class="map-box"></div></div>
  <div class="card card-flush">
    <div class="card-head"><h2>Countries</h2></div>
    @if ($rp['countries'])<div class="table-wrap"><table class="table"><thead><tr><th>Country</th><th class="right">Visitors</th><th class="right">Page views</th></tr></thead><tbody>
    @foreach ($rp['countries'] as $c)<tr><td>{{ $c['name'] }}</td><td class="right">{!! (int) $c['visitors'] !!}</td><td class="right">{!! (int) $c['views'] !!}</td></tr>@endforeach
    </tbody></table></div>@else<p class="muted small" style="padding:0 20px 20px">No data yet.</p>@endif
  </div>
</div>

<div class="alert is-info small" style="margin-top:18px">{!! icon('shield', 'icon icon-sm') !!}<span><strong>Privacy:</strong> these statistics use no cookies and store no IP addresses. Visitors are counted with a hash that changes every day, so the same person on two different days counts twice. Countries are estimated from the browser's time zone (or a CDN header if available) and are not exact. Visitors with "Do Not Track" enabled and known bots are not counted.</span></div>
@endsection
