@extends('admin.layout')

@section('content')
@php use App\Models\Tour as Catalog; @endphp
<details class="card new-cat">
  <summary><span class="nc-plus">{!! icon('plus', 'icon icon-sm') !!}</span><span class="nc-text"><strong>New category</strong><small>Group tours on the website, e.g. "Boat trips"</small></span><span class="nc-chev">{!! icon('chevron-down', 'icon icon-sm') !!}</span></summary>
  <div class="nc-body">@include('admin.categories._form', ['c' => new \App\Models\Category(['region' => 'zanzibar', 'sort_order' => count($rows), 'is_visible' => true])])</div>
</details>
<div class="card card-flush">
  <table class="table table-stack">
    <thead><tr><th>Category</th><th>Region</th><th>Tours</th><th>Visible</th><th></th></tr></thead>
    <tbody>
    @foreach ($rows as $c)
      <tr x-data="{ edit: false }">
        <td data-label="Category"><strong>{{ $c['name'] }}</strong><span class="sub">/{!! $c['slug'] === 'spirituelle-reisen' ? 'spirituelle-reisen' : 'kategorie/' . e($c['slug']) !!}</span>
          <div x-show="edit" x-cloak style="margin-top:12px">@include('admin.categories._form', ['c' => $c])</div></td>
        <td data-label="Region">{{ Catalog::REGIONS_EN[$c['region']] ?? $c['region'] }}</td>
        <td data-label="Tours">{!! (int) $c['tour_count'] !!}</td>
        <td data-label="Visible">{!! $c['is_visible'] ? pill('active', 'Yes') : pill('inactive', 'No') !!}</td>
        <td class="actions">
          <button type="button" class="icon-btn" @click="edit = !edit" title="Edit">{!! icon('edit', 'icon icon-sm') !!}</button>
          <form method="post" action="{!! url('admin/categories/' . $c['id'] . '/delete') !!}" data-confirm="Delete the category &quot;{{ $c['name'] }}&quot;? {!! (int) $c['tour_count'] !!} tour(s) will lose their category." data-confirm-label="Delete">@csrf<button class="icon-btn is-danger" title="Delete">{!! icon('trash', 'icon icon-sm') !!}</button></form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endsection
