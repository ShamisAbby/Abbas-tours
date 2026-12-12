@extends('admin.layout')

@section('content')
<div class="grid grid-2">
  <div class="card">
    <h2 class="card-title" style="margin-bottom:12px">Categories</h2>
    @foreach ($categories as $c)
    <form method="post" action="{!! url('admin/blog/taxonomy') !!}" class="tx-row">
      @csrf<input type="hidden" name="action" value="category.save"><input type="hidden" name="id" value="{!! (int) $c['id'] !!}">
      <div class="tx-main">
        <div class="field"><label>Name</label><input type="text" name="name" value="{{ $c['name'] }}"></div>
        <div class="field tx-order"><label>Order</label><input type="number" name="sort_order" value="{!! (int) $c['sort_order'] !!}"></div>
      </div>
      <div class="field"><input type="text" name="description" value="{{ $c['description'] }}" placeholder="Description (German)"></div>
      <div class="tx-foot">
        <span class="muted small">{!! (int) $c['n'] !!} article(s) · /blog/kategorie/{{ $c['slug'] }}</span>
        <span class="tx-actions"><button class="btn btn-light btn-sm">Save</button>
        <button class="icon-btn is-danger" name="action" value="category.delete" title="Delete" data-confirm="Delete this category? {!! (int) $c['n'] !!} article(s) will have no category." data-confirm-label="Delete">{!! icon('trash', 'icon icon-sm') !!}</button></span>
      </div>
    </form>
    @endforeach
    <form method="post" action="{!! url('admin/blog/taxonomy') !!}" class="tx-row tx-new">@csrf<input type="hidden" name="action" value="category.save">
      <div class="tx-main"><div class="field"><label>New category</label><input type="text" name="name" required placeholder="e.g. Reisetipps"></div><div class="field tx-order"><label>Order</label><input type="number" name="sort_order" value="{!! count($categories) !!}"></div></div>
      <div class="tx-foot"><span></span><button class="btn btn-primary btn-sm">{!! icon('plus', 'icon icon-sm') !!} Add category</button></div></form>
  </div>
  <div class="card">
    <h2 class="card-title" style="margin-bottom:12px">Tags</h2>
    <p class="muted small">Tags are created automatically when you add them to an article.</p>
    <div class="tx-tags">
    @foreach ($tags as $t)
    <form method="post" action="{!! url('admin/blog/taxonomy') !!}" class="tx-tag">
      @csrf<input type="hidden" name="action" value="tag.save"><input type="hidden" name="id" value="{!! (int) $t['id'] !!}">
      <input class="input" type="text" name="name" value="{{ $t['name'] }}" aria-label="Tag name"><span class="tx-count" title="Articles">{!! (int) $t['n'] !!}</span>
      <button class="btn btn-light btn-sm">Save</button>
      <button class="icon-btn is-danger" name="action" value="tag.delete" title="Delete" data-confirm="Delete tag &quot;{{ $t['name'] }}&quot;?" data-confirm-label="Delete">{!! icon('trash', 'icon icon-sm') !!}</button>
    </form>
    @endforeach
    </div>
  </div>
</div>
@endsection
