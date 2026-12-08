@extends('admin.layout')

@section('actions')
<a class="btn btn-primary btn-sm" href="{!! url('admin/destinations/create') !!}">{!! icon('plus', 'icon icon-sm') !!} New destination</a>
@endsection

@section('content')
<div class="card card-flush">
  <table class="table table-stack">
    <thead><tr><th></th><th>Destination</th><th>Region</th><th>Tours</th><th>Status</th><th></th></tr></thead>
    <tbody>@foreach ($rows as $d)
      <tr>
        <td><img class="thumb" src="{{ media_variant($d['image'], 'thumb') }}" alt=""></td>
        <td data-label="Destination"><a class="row-link" href="{!! url('admin/destinations/' . $d['id'] . '/edit') !!}">{{ $d['name'] }}</a><span class="sub">/reiseziele/{{ $d['slug'] }}</span></td>
        <td data-label="Region">{!! $d['region'] === 'tanzania' ? 'Mainland Tanzania' : 'Zanzibar' !!}</td>
        <td data-label="Tours">{!! (int) $d['tour_count'] !!}</td>
        <td data-label="Status">{!! $d['is_published'] ? pill('published') : pill('draft') !!}</td>
        <td class="actions"><a class="icon-btn" href="{!! url('admin/destinations/' . $d['id'] . '/edit') !!}">{!! icon('edit', 'icon icon-sm') !!}</a>
          <form method="post" action="{!! url('admin/destinations/' . $d['id'] . '/delete') !!}" data-confirm="Delete &quot;{{ $d['name'] }}&quot;? Tours keep existing but lose this destination." data-confirm-label="Delete">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form></td>
      </tr>
    @endforeach</tbody>
  </table>
</div>
@endsection
