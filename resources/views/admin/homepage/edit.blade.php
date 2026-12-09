@extends('admin.layout')

@section('head')
{!! quill_assets() !!}
@endsection

@section('content')
@php
$d = $s['data'];
$has = fn (string $f) => in_array($f, $fields, true);
$icons = ['compass' => 'Compass', 'shield' => 'Shield', 'heart' => 'Heart', 'message' => 'Message', 'star' => 'Star', 'users' => 'People', 'binoculars' => 'Binoculars', 'boat' => 'Boat', 'leaf' => 'Leaf', 'sun' => 'Sun', 'map' => 'Map', 'mosque' => 'Mosque', 'clock' => 'Clock', 'check' => 'Check'];
$selected = array_map('intval', (array) ($d['tour_ids'] ?? []));
@endphp
<form method="post" action="{!! url('admin/homepage/' . $s['id']) !!}">
  @csrf
  <div class="split">
    <div>
      <div class="card">
        @if ($has('eyebrow')){!! f_text('eyebrow', 'Small heading (eyebrow)', $s['eyebrow']) !!}@endif
        @if ($has('title')){!! f_textarea('title', 'Title', $s['title'], 2, $s['section_key'] === 'hero' ? 'a line break starts a new line' : null) !!}@endif
        @if ($has('subtitle')){!! f_textarea('subtitle', $s['section_key'] === 'hero' ? 'Intro text' : 'Subtitle / description', $s['subtitle'], 3) !!}@endif
        @if ($has('body')){!! f_editor('body', 'Text', $s['body'], 'Replace the placeholder with your real company introduction', true) !!}@endif
        @if ($has('checks')){!! f_textarea('checks', 'Check-mark points', implode("\n", (array) ($d['checks'] ?? [])), 3, 'one per line') !!}@endif
        @if ($has('button'))<div class="form-grid">{!! f_text('button_label', 'Button label', $s['button_label']) !!}{!! f_text('button_url', 'Button link', $s['button_url'], [], 'e.g. touren, safaris, kontakt') !!}</div>@endif
        @if ($has('hero'))<div class="form-grid">{!! f_text('secondary_label', 'Second button ("Angebot anfordern" popup)', $d['secondary_label'] ?? '') !!}</div>@endif
      </div>

      @if ($has('hero'))
      <div class="card" x-data="galleryField({{ json_encode(array_map(fn ($x) => ['path' => $x['path'], 'thumb' => media_variant($x['path'], 'thumb'), 'alt' => ''], array_values(array_filter((array) ($d['slides'] ?? []), fn ($x) => is_array($x) && !empty($x['path']))))) }})">
        <h2 class="card-title">More hero images (fading slideshow)</h2>
        <p class="muted small">The main image (right column) is shown first. Add up to 8 more here and the hero fades smoothly from one to the next every few seconds. Use wide, bright photos (1800 px or more).</p>
        <div class="gallery-list">
          <template x-for="(it, i) in items" :key="it.path + i">
            <div class="gallery-item">
              <img :src="it.thumb" alt="">
              <input type="hidden" :name="`slides[${i}][path]`" :value="it.path">
              <div class="gi-bar"><button type="button" class="icon-btn" @click="move(i, -1)">{!! icon('chevron-left', 'icon icon-xs') !!}</button><button type="button" class="icon-btn" @click="move(i, 1)">{!! icon('chevron-right', 'icon icon-xs') !!}</button><button type="button" class="icon-btn is-danger" @click="remove(i)" style="margin-left:auto">{!! icon('trash', 'icon icon-xs') !!}</button></div>
            </div>
          </template>
          <button type="button" class="add-tile" @click="items.length < 8 && add()">{!! icon('plus') !!} Add photos</button>
        </div>
      </div>
      @endif

      @if ($has('items'))
      <div class="card" x-data="repeater({{ json_encode($d['items'] ?? []) }}, { icon: 'check', title: '', text: '' })">
        <div class="card-head"><h2>Feature boxes</h2><button type="button" class="btn btn-light btn-sm" @click="add()">{!! icon('plus', 'icon icon-sm') !!} Add</button></div>
        <template x-for="(row, i) in rows" :key="row._k"><div class="rep-row">
          <div class="rep-tools"><button type="button" class="icon-btn" @click="move(i, -1)">{!! icon('arrow-up', 'icon icon-xs') !!}</button><button type="button" class="icon-btn is-danger" @click="remove(i)">{!! icon('trash', 'icon icon-xs') !!}</button></div>
          <div class="rep-inline" style="grid-template-columns: 160px 1fr; padding-right:80px"><div class="field"><label>Icon</label><select :name="`items[${i}][icon]`" x-model="row.icon">@foreach ($icons as $k => $l)<option value="{!! $k !!}">{!! $l !!}</option>@endforeach</select></div><div class="field"><label>Title</label><input :name="`items[${i}][title]`" x-model="row.title"></div></div>
          <div class="field" style="margin-top:8px"><label>Text</label><textarea rows="2" :name="`items[${i}][text]`" x-model="row.text"></textarea></div>
        </div></template>
      </div>
      @endif

      @if ($has('steps'))
      <div class="card" x-data="repeater({{ json_encode($d['steps'] ?? []) }}, { title: '', text: '' })">
        <div class="card-head"><h2>Steps</h2><button type="button" class="btn btn-light btn-sm" @click="add()">{!! icon('plus', 'icon icon-sm') !!} Add step</button></div>
        <template x-for="(row, i) in rows" :key="row._k"><div class="rep-row">
          <div class="rep-tools"><button type="button" class="icon-btn" @click="move(i, -1)">{!! icon('arrow-up', 'icon icon-xs') !!}</button><button type="button" class="icon-btn is-danger" @click="remove(i)">{!! icon('trash', 'icon icon-xs') !!}</button></div>
          <div class="field" style="padding-right:80px"><label x-text="'Step ' + (i + 1)"></label><input :name="`steps[${i}][title]`" x-model="row.title"></div>
          <div class="field"><label>Text</label><textarea rows="2" :name="`steps[${i}][text]`" x-model="row.text"></textarea></div>
        </div></template>
      </div>
      @endif

      @if ($has('tours'))
      <div class="card">
        <h2 class="card-title">Featured tours</h2>
        <p class="muted small">Pick specific tours (hold Ctrl/Cmd to select several); they appear in the order of this list. Leave empty to show all tours marked "Featured". Only verified, published tours appear on the website.</p>
        <select name="tour_ids[]" multiple size="10" style="width:100%;padding:8px;border:1px solid var(--line);border-radius:8px">
          @foreach ($tours as $t)<option value="{!! (int) $t['id'] !!}"{!! in_array((int) $t['id'], $selected, true) ? ' selected' : '' !!}>{{ ($t['tour_type'] === 'safari' ? '[Safari] ' : '') . $t['title'] }}{!! $t['status'] === 'published' && $t['verified_at'] ? '' : ' (hidden)' !!}</option>@endforeach
        </select>
      </div>
      @endif
    </div>
    <aside>
      <div class="card">
        {!! f_switch('is_visible', 'Show this section', (bool) $s['is_visible']) !!}
        <button class="btn btn-primary" style="width:100%">Save section</button>
      </div>
      @if ($has('image'))
      <div class="card">
        {!! f_image('image', 'Image', $s['image'], 'empty = built-in placeholder') !!}
        {!! f_text('image_alt', 'Image description (alt, German)', $d['image_alt'] ?? '') !!}
        @if ($has('image_2')){!! f_image('image_2', 'Second image', $s['image_2']) !!}{!! f_text('image_2_alt', 'Second image description', $d['image_2_alt'] ?? '') !!}@endif
      </div>
      @endif
    </aside>
  </div>
</form>
@endsection
