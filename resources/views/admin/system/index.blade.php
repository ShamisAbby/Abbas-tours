@extends('admin.layout')

@section('content')
<div class="grid grid-2">
  <form class="card" method="post" action="{!! url('admin/system/maintenance') !!}" {!! $maintenance ? '' : 'data-confirm="Visitors will only see the maintenance page (HTTP 503 for search engines) until you switch it off." data-confirm-title="Enable maintenance mode?" data-confirm-label="Enable"' !!}>
    @csrf
    <div class="card-head"><h2>Maintenance mode</h2>{!! $maintenance ? pill('failed', 'ON') : pill('active', 'OFF') !!}</div>
    <p class="muted small">When ON, visitors see a professional maintenance page and search engines receive a temporary "503 Service Unavailable" with Retry-After. Signed-in administrators can still browse the site and use the dashboard.</p>
    {!! f_textarea('message', 'Message for visitors (German)', $message, 2) !!}
    <input type="hidden" name="enabled" value="{!! $maintenance ? '0' : '1' !!}">
    <button class="btn {!! $maintenance ? 'btn-success' : 'btn-danger' !!}">{!! $maintenance ? 'Switch OFF – make website public' : 'Switch ON' !!}</button>
  </form>

  <form class="card" method="post" action="{!! url('admin/system/cache') !!}" data-confirm="Clear all caches now? This is safe – uploads and data are not touched." data-confirm-tone="primary" data-confirm-label="Clear caches">
    @csrf
    <div class="card-head"><h2>Caches</h2></div>
    <p class="muted small">Clears the application cache (settings, menus, sitemap, rate limits), compiled views, PHP OPcache where available and analytics rows older than 25 months; cached configuration and routes are rebuilt. Uploaded images, database records and application files are never deleted.</p>
    <button class="btn btn-light">{!! icon('refresh', 'icon icon-sm') !!} Clear all caches</button>
  </form>
</div>

<div class="card" style="margin-top:18px">
  <div class="card-head"><h2>Backups</h2>
    <form method="post" action="{!! url('admin/system/backup') !!}" class="btn-row">@csrf<label class="check" style="margin:0"><input type="checkbox" name="include_env" value="1"> include .env (contains passwords)</label><button class="btn btn-primary btn-sm">{!! icon('database', 'icon icon-sm') !!} Create backup now</button></form>
  </div>
  <p class="muted small">A backup contains the complete database (tours, bookings, content, settings – the SMTP password stays encrypted). Backups are stored outside the public folder. Download them regularly and keep copies off the server. Uploaded photos (public/uploads) are backed up separately – see docs/BACKUP.md for both and for the restore procedure.</p>
  @if ($backups)
  <table class="table"><thead><tr><th>File</th><th>Created</th><th>Size</th><th></th></tr></thead><tbody>
  @foreach ($backups as $bk)<tr><td>{{ $bk['name'] }}</td><td class="muted">{{ en_date($bk['date'], true) }}</td><td>{!! round($bk['size'] / 1024) !!} KB</td><td class="actions"><a class="btn btn-light btn-sm" href="{!! url('admin/system/backup/' . $bk['name']) !!}">{!! icon('download', 'icon icon-sm') !!} Download</a> <form method="post" action="{!! url('admin/system/backup/' . $bk['name'] . '/delete') !!}" data-confirm="Delete this backup file?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form></td></tr>@endforeach
  </tbody></table>
  @else<p class="muted">No backups yet.</p>@endif
</div>

<div class="card" style="margin-top:18px">
  <div class="card-head"><h2>Server information</h2></div>
  <dl class="kv">@foreach ($env as $k => $v)<dt>{{ $k }}</dt><dd{!! str_contains((string) $v, 'NO') || str_contains((string) $v, 'debug ON') ? ' style="color:var(--bad)"' : '' !!}>{{ (string) $v }}</dd>@endforeach</dl>
</div>
@endsection
