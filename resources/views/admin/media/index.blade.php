@extends('admin.layout')

@section('content')
<div class="dropzone" x-data="uploader()" :class="{ 'is-over': over }" @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; upload($event.dataTransfer.files)" style="margin-bottom:18px">
  {!! icon('upload') !!}
  <p class="mb-0"><strong>Drag & drop photos here</strong> or <label class="link" style="cursor:pointer">choose files<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden @change="upload($event.target.files)"></label></p>
  <p class="small mb-0">JPG, PNG, WebP or GIF · max {!! (int) config('site.uploads.max_mb') !!} MB each · resized automatically (max {!! (int) config('site.uploads.max_width') !!} px), metadata removed, WebP versions created{!! function_exists('imagewebp') ? '' : ' (WebP not supported on this server)' !!}</p>
  <p x-show="busy" x-cloak style="margin-top:8px"><strong x-text="`Uploading ${done} / ${total}…`"></strong></p>
  <template x-for="err in errors"><p class="small" style="color:var(--bad)" x-text="err"></p></template>
</div>
<form class="filters" method="get"><div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ request()->query('q') }}" placeholder="File name or description"></div><div class="field"><button class="btn btn-primary">Search</button></div><p class="muted small" style="margin:0 0 10px auto">{{ $rows->total() }} image(s)</p></form>
@if ($rows->isNotEmpty())
<div class="media-grid">
  @foreach ($rows as $m)
  <div class="media-card">
    <a href="{{ media_url($m['path']) }}" target="_blank"><img src="{{ media_variant($m['path'], 'thumb') }}" alt="{{ $m['alt'] ?? '' }}" loading="lazy"></a>
    <div class="mc-body">
      <span class="mc-name" title="{{ $m['original_name'] }}">{{ $m['original_name'] }}</span>
      <span class="muted">{!! (int) $m['width'] !!}×{!! (int) $m['height'] !!} · {!! round($m['size'] / 1024) !!} KB{!! $m['has_webp'] ? ' · WebP' : '' !!}</span>
      <form method="post" action="{!! url('admin/media/' . $m['id']) !!}">@csrf<input name="alt" value="{{ $m['alt'] ?? '' }}" placeholder="Description (alt text)" onchange="this.form.requestSubmit()"></form>
      <div class="btn-row" style="justify-content:space-between">
        <span class="small {!! $usage[$m['id']] ? '' : 'muted' !!}">{!! $usage[$m['id']] ? 'Used ' . $usage[$m['id']] . '×' : 'Unused' !!}</span>
        <form method="post" action="{!! url('admin/media/' . $m['id'] . '/delete') !!}" data-confirm="Delete this image and all its sizes permanently?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger" title="Delete">{!! icon('trash', 'icon icon-xs') !!}</button></form>
      </div>
    </div>
  </div>
  @endforeach
</div>
{{ $rows->links('admin.partials.pagination') }}
@else<div class="card empty">{!! icon('image') !!}<p>No images uploaded yet. The website currently uses built-in illustrated placeholders – upload your own professional photos here.</p></div>@endif
@endsection
