@extends('admin.layout')

@section('content')
<div class="grid grid-2">
  <div class="card">
    <h2 class="card-title" style="margin-bottom:12px">Categories</h2>
    @foreach ($categories as $c)
    <form method="post" action="{!! url('admin/blog/taxonomy') !!}" class="rep-row">
      @csrf<input type="hidden" name="action" value="category.save"><input type="hidden" name="id" value="{!! (int) $c['id'] !!}">
      <div class="rep-inline" style="grid-template-columns: 2fr 70px auto auto">
        <div class="field"><label>Name</label><input name="name" value="{{ $c['name'] }}"></div>
        <div class="field"><label>Order</label><input type="number" name="sort_order" value="{!! (int) $c['sort_order'] !!}"></div>
        <button class="btn btn-light btn-sm">Save</button>
        <button class="icon-btn is-danger" name="action" value="category.delete" data-confirm="Delete this category? {!! (int) $c['n'] !!} article(s) will have no category." data-confirm-label="Delete">{!! icon('trash', 'icon icon-sm') !!}</button>
      </div>
      <div class="field" style="margin-top:8px"><input name="description" value="{{ $c['description'] }}" placeholder="Description (German)"></div>
      <span class="muted small">{!! (int) $c['n'] !!} article(s) · /blog/kategorie/{{ $c['slug'] }}</span>
    </form>
    @endforeach
    <form method="post" action="{!! url('admin/blog/taxonomy') !!}" class="rep-row">@csrf<input type="hidden" name="action" value="category.save">
      <div class="rep-inline" style="grid-template-columns: 2fr 70px auto"><div class="field"><label>New category</label><input name="name" required></div><div class="field"><label>Order</label><input type="number" name="sort_order" value="{!! count($categories) !!}"></div><button class="btn btn-primary btn-sm">Add</button></div></form>
  </div>
  <div class="card">
    <h2 class="card-title" style="margin-bottom:12px">Tags</h2>
    <p class="muted small">Tags are created automatically when you add them to an article.</p>
    @foreach ($tags as $t)
    <form method="post" action="{!! url('admin/blog/taxonomy') !!}" class="rep-inline" style="grid-template-columns: 1fr auto auto auto; margin-bottom:8px">
      @csrf<input type="hidden" name="action" value="tag.save"><input type="hidden" name="id" value="{!! (int) $t['id'] !!}">
      <div class="field"><input name="name" value="{{ $t['name'] }}"></div><span class="muted small">{!! (int) $t['n'] !!}</span>
      <button class="btn btn-light btn-sm">Save</button>
      <button class="icon-btn is-danger" name="action" value="tag.delete" data-confirm="Delete tag &quot;{{ $t['name'] }}&quot;?" data-confirm-label="Delete">{!! icon('trash', 'icon icon-sm') !!}</button>
    </form>
    @endforeach
  </div>
</div>
@endsection
