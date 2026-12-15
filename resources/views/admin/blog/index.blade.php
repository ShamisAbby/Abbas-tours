@extends('admin.layout')

@section('actions')
<a class="btn btn-light btn-sm" href="{!! url('admin/blog/taxonomy') !!}" title="Categories & tags" aria-label="Categories & tags">{!! icon('tag', 'icon icon-sm') !!}<span class="btn-label"> Categories & tags</span></a><a class="btn btn-primary btn-sm" href="{!! url('admin/blog/create') !!}">{!! icon('plus', 'icon icon-sm') !!} New article</a>
@endsection

@section('content')
<nav class="tabs">@foreach (['' => 'All', 'published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Drafts'] as $k => $l)<a href="{!! url('admin/blog' . ($k ? '?status=' . $k : '')) !!}" class="{!! $status === $k ? 'is-active' : '' !!}">{!! $l !!}<span class="count">{!! (int) ($counts[$k] ?? 0) !!}</span></a>@endforeach</nav>
<form class="filters filters-inline" method="get">@if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif<div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ request()->query('q') }}"></div><div class="field"><button class="btn btn-primary">Search</button></div></form>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <table class="table table-stack table-blog">
    <thead><tr><th></th><th>Article</th><th>Category</th><th>Status</th><th>Publication</th><th>Views</th><th></th></tr></thead>
    <tbody>@foreach ($rows as $p) @php $live = $p->isLive(); @endphp
      <tr>
        <td class="td-thumb"><img class="thumb" src="{{ media_variant($p['image'], 'thumb') }}" alt=""></td>
        <td data-label="Article"><a class="row-link" href="{!! url('admin/blog/' . $p['id'] . '/edit') !!}">{{ $p['title'] }}</a><span class="sub">/blog/{{ $p['slug'] }}{!! $p['is_featured'] ? ' · ★ featured' : '' !!}</span></td>
        <td data-label="Category">{{ $p['category_name'] ?: '—' }}</td>
        <td data-label="Status">{!! pill($p['status']) !!}{!! $p['status'] === 'scheduled' && $live ? ' ' . pill('published', 'live') : '' !!}</td>
        <td data-label="Publication" class="nowrap muted">{!! $p['published_at'] ? e(en_date($p['published_at'], true)) : '—' !!}</td>
        <td data-label="Views">{!! (int) $p['views'] !!}</td>
        <td class="actions">
          <a class="icon-btn" href="{!! url('admin/blog/' . $p['id'] . '/preview') !!}" target="_blank" title="Preview">{!! icon('eye', 'icon icon-sm') !!}</a>
          <a class="icon-btn" href="{!! url('admin/blog/' . $p['id'] . '/edit') !!}" title="Edit">{!! icon('edit', 'icon icon-sm') !!}</a>
          <form method="post" action="{!! url('admin/blog/' . $p['id'] . '/delete') !!}" data-confirm="Delete &quot;{{ $p['title'] }}&quot; permanently?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger" title="Delete">{!! icon('trash', 'icon icon-sm') !!}</button></form>
        </td>
      </tr>
    @endforeach</tbody>
  </table>
  {{ $rows->links('admin.partials.pagination') }}
  @else<div class="empty">{!! icon('book') !!}<p>No articles yet.</p></div>@endif
</div>
@endsection
