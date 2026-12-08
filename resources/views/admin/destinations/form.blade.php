@extends('admin.layout')

@section('head')
{!! quill_assets() !!}
@endsection

@section('content')
@php
$gallery = array_map(fn ($p) => ['path' => $p, 'thumb' => media_variant($p, 'thumb'), 'alt' => ''], json_list($d['gallery']));
@endphp
<form method="post" action="{!! url($d['id'] ? 'admin/destinations/' . $d['id'] : 'admin/destinations') !!}">
  @csrf
  <div class="split">
    <div>
      <div class="card">
        <div class="form-grid">
          {!! f_text('name', 'Name (German)', $d['name'], ['required' => true]) !!}
          {!! f_text('slug', 'URL slug', $d['slug'], [], '/reiseziele/…') !!}
          {!! f_select('region', 'Region', ['zanzibar' => 'Zanzibar', 'tanzania' => 'Mainland Tanzania'], $d['region']) !!}
          {!! f_text('sort_order', 'Order', (string) $d['sort_order'], ['type' => 'number']) !!}
        </div>
        {!! f_textarea('summary', 'Short description (German)', $d['summary'], 2) !!}
        {!! f_editor('description', 'Description (German)', $d['description']) !!}
      </div>
      <div class="card">
        {!! f_image('image', 'Featured image', $d['image']) !!}
        <div class="field" x-data="galleryField({{ json_encode($gallery) }})"><span class="label">Gallery</span>
          <div class="gallery-list">
            <template x-for="(it, i) in items" :key="it.path + i"><div class="gallery-item"><img :src="it.thumb" alt=""><input type="hidden" :name="`gallery[${i}][path]`" :value="it.path"><div class="gi-bar"><button type="button" class="icon-btn" @click="move(i, -1)">{!! icon('chevron-left', 'icon icon-xs') !!}</button><button type="button" class="icon-btn is-danger" style="margin-left:auto" @click="remove(i)">{!! icon('trash', 'icon icon-xs') !!}</button></div></div></template>
            <button type="button" class="add-tile" @click="add()">{!! icon('plus') !!} Add photos</button>
          </div>
        </div>
      </div>
      <div class="card">
        {!! f_text('seo_title', 'SEO title', $d['seo_title']) !!}
        {!! f_textarea('seo_description', 'Meta description', $d['seo_description'], 2) !!}
      </div>
    </div>
    <aside>
      <div class="card">
        {!! f_switch('is_published', 'Published', (bool) $d['is_published']) !!}
        <button class="btn btn-primary" style="width:100%">Save destination</button>
      </div>
      @if ($d['id'])<div class="card"><h2 class="card-title">Associated tours</h2>@if ($tours->isNotEmpty())<ul class="list">@foreach ($tours as $t)<li><a class="title" href="{!! url('admin/tours/' . $t['id'] . '/edit') !!}">{{ $t['title'] }}</a>{!! $t['verified_at'] && $t['status'] === 'published' ? pill('published', 'Live') : pill('draft', 'Hidden') !!}</li>@endforeach</ul>@else<p class="muted small">Assign tours to this destination in the tour editor.</p>@endif</div>@endif
    </aside>
  </div>
</form>
@endsection
