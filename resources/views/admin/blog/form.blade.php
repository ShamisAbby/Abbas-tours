@extends('admin.layout')

@section('head')
{!! quill_assets() !!}
@endsection

@section('content')
@php
$p = $post;
$catOpts = ['' => '— None —'] + $categories->pluck('name', 'id')->all();
$pubVal = $p->published_at?->format('Y-m-d\TH:i') ?? '';
@endphp
<form method="post" action="{!! url($p['id'] ? 'admin/blog/' . $p['id'] : 'admin/blog') !!}" x-data="{ status: '{{ (string) fv('status', $p['status']) }}' }">
  @csrf
  <div class="split">
    <div>
      <div class="card">
        <div x-data="slugField({{ json_encode((string) fv('slug', $p['slug'])) }})">
          {!! str_replace('<input ', '<input @input="fromTitle($event.target.value)" ', f_text('title', 'Title (German)', $p['title'], ['required' => true])) !!}
          <div class="field"><label for="f_slug">URL</label><div class="input-group"><span>/blog/</span><input id="f_slug" name="slug" x-model="slug" @input="touched = true"></div>@if ($e = error_for('slug'))<span class="error">{{ $e }}</span>@endif</div>
        </div>
        {!! f_textarea('excerpt', 'Excerpt / teaser (German)', $p['excerpt'], 2, 'max. 500 characters', ['maxlength' => 500]) !!}
        {!! f_editor('content', 'Article (German)', $p['content'], 'Use headings, lists and links – no HTML needed') !!}
      </div>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:12px">SEO</h2>
        {!! f_text('seo_title', 'SEO title', $p['seo_title'], ['maxlength' => 190], 'empty = article title') !!}
        {!! f_textarea('seo_description', 'Meta description', $p['seo_description'], 2, '140–160 characters recommended', ['maxlength' => 300]) !!}
      </div>
    </div>
    <aside>
      <div class="card">
        <div class="field"><label for="f_status">Status</label>
          <select id="f_status" name="status" x-model="status"><option value="draft">Draft</option><option value="published">Published</option><option value="scheduled">Scheduled</option></select></div>
        <div class="field" x-show="status !== 'draft'"><label for="f_pub" x-text="status === 'scheduled' ? 'Publish on' : 'Publication date'"></label><input id="f_pub" type="datetime-local" name="publish_at" value="{{ (string) fv('publish_at', $pubVal) }}">@if ($e = error_for('publish_at'))<span class="error">{{ $e }}</span>@endif</div>
        {!! f_switch('is_featured', 'Featured article', (bool) $p['is_featured']) !!}
        <div class="btn-row">
          <button class="btn btn-primary" style="flex:1">Save</button>
          <button class="btn btn-light" name="after" value="preview" formtarget="_self">{!! icon('eye', 'icon icon-sm') !!} Save & preview</button>
        </div>
      </div>
      <div class="card">
        {!! f_select('category_id', 'Category', $catOpts, (string) $p['category_id']) !!}
        {!! f_text('tags', 'Tags', $tags, ['list' => 'tag-list'], 'comma separated') !!}
        <datalist id="tag-list">@foreach ($allTags as $t)<option value="{{ $t['name'] }}">@endforeach</datalist>
        {!! f_text('author_name', 'Author name (shown publicly)', $p['author_name']) !!}
      </div>
      <div class="card">
        {!! f_image('image', 'Featured image', $p['image']) !!}
        {!! f_text('image_alt', 'Image alt text (German)', $p['image_alt']) !!}
      </div>
    </aside>
  </div>
</form>
@endsection
