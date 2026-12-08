@extends('admin.layout')

@section('content')
<div class="card" style="margin-bottom:18px">
  <h2 class="card-title">Add redirect</h2>
  <p class="muted small">Use this for old website addresses (e.g. after moving from a previous site) so visitors and Google land on the right page. When you change the URL of a tour, page, category, destination or article, a redirect is created automatically.</p>
  <form method="post" action="{!! url('admin/redirects') !!}" class="rep-inline" style="grid-template-columns: 1fr 1fr 140px auto">
    @csrf
    <div class="field"><label>Old path</label><input name="from_path" placeholder="/old-page.html" required></div>
    <div class="field"><label>New path or URL</label><input name="to_path" placeholder="/safaris" required></div>
    <div class="field"><label>Type</label><select name="status_code"><option value="301">301 permanent</option><option value="302">302 temporary</option></select></div>
    <button class="btn btn-primary">Add</button>
  </form>
</div>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <table class="table table-stack"><thead><tr><th>Old path</th><th>Redirects to</th><th>Type</th><th>Hits</th><th></th></tr></thead><tbody>
  @foreach ($rows as $x)<tr><td data-label="Old">{{ $x['from_path'] }}</td><td data-label="New">{{ $x['to_path'] }}</td><td data-label="Type">{!! (int) $x['status_code'] !!}</td><td data-label="Hits">{!! (int) $x['hits'] !!}</td><td class="actions"><form method="post" action="{!! url('admin/redirects/' . $x['id'] . '/delete') !!}" data-confirm="Delete this redirect?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form></td></tr>@endforeach
  </tbody></table>
  @else<div class="empty">{!! icon('route') !!}<p>No redirects yet.</p></div>@endif
</div>
@endsection
