@extends('admin.layout')

@section('actions')
<a class="btn btn-primary btn-sm" href="{!! url('admin/pages/create') !!}">{!! icon('plus', 'icon icon-sm') !!} New page</a>
@endsection

@section('content')
<div class="card card-flush">
  <table class="table table-stack">
    <thead><tr><th>Page</th><th>Template</th><th>Status</th><th>Updated</th><th></th></tr></thead>
    <tbody>@foreach ($rows as $p) @php $hasPlaceholder = str_contains((string) $p['content'], 'PLATZHALTER'); @endphp
      <tr>
        <td data-label="Page"><a class="row-link" href="{!! url('admin/pages/' . $p['id'] . '/edit') !!}">{{ $p['title'] }}</a><span class="sub">/{!! $p['slug'] === 'startseite' ? '' : e($p['slug']) !!}{!! $p['is_system'] ? ' · built-in' : '' !!}</span></td>
        <td data-label="Template">{{ ucfirst($p['template']) }}</td>
        <td data-label="Status">{!! pill($p['status']) !!}{!! $hasPlaceholder ? ' ' . pill('pending', 'Needs your input') : '' !!}</td>
        <td data-label="Updated" class="muted nowrap">{{ en_date($p['updated_at']) }}</td>
        <td class="actions">
          @if ($p['status'] === 'published' && $p['slug'] !== 'startseite')<a class="icon-btn" href="{!! url($p['slug']) !!}" target="_blank">{!! icon('eye', 'icon icon-sm') !!}</a>@endif
          <a class="icon-btn" href="{!! url('admin/pages/' . $p['id'] . '/edit') !!}">{!! icon('edit', 'icon icon-sm') !!}</a>
          @if (!$p['is_system'])<form method="post" action="{!! url('admin/pages/' . $p['id'] . '/delete') !!}" data-confirm="Delete the page &quot;{{ $p['title'] }}&quot;?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form>@endif
        </td>
      </tr>
    @endforeach</tbody>
  </table>
</div>
@endsection
