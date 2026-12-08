@extends('admin.layout')

@section('head')
{!! quill_assets() !!}
@endsection

@section('content')
<form method="post" action="{!! url($p['id'] ? 'admin/pages/' . $p['id'] : 'admin/pages') !!}">
  @csrf
  <div class="split">
    <div>
      @if (str_contains((string) $p['content'], 'PLATZHALTER'))<div class="alert is-warning">{!! icon('alert') !!}<span>This page still contains <strong>[PLATZHALTER]</strong> markers (highlighted in yellow on the website). Replace them with your real information{!! $p['template'] === 'legal' ? ' and have the legal text reviewed by a lawyer' : '' !!}.</span></div>@endif
      <div class="card">
        {!! f_text('title', 'Title (German)', $p['title'], ['required' => true]) !!}
        @if ($p['is_system'])<p class="small muted">URL: /{{ $p['slug'] }} (built-in page, URL fixed)</p><input type="hidden" name="slug" value="{{ $p['slug'] }}">@else{!! f_text('slug', 'URL', $p['slug'], [], 'empty = from title') !!}@endif
        {!! f_textarea('intro', 'Intro line under the title', $p['intro'], 2) !!}
        {!! f_editor('content', 'Content (German)', $p['content']) !!}
      </div>
      <div class="card">
        {!! f_text('seo_title', 'SEO title', $p['seo_title']) !!}
        {!! f_textarea('seo_description', 'Meta description', $p['seo_description'], 2) !!}
      </div>
    </div>
    <aside>
      <div class="card">
        @if (!$p['is_system']){!! f_select('status', 'Status', ['draft' => 'Draft', 'published' => 'Published'], $p['status']) !!}@else<input type="hidden" name="status" value="published">@endif
        {!! f_select('template', 'Layout', ['default' => 'Standard page', 'about' => 'About page (team photo, destinations)', 'legal' => 'Legal text'], $p['template']) !!}
        <button class="btn btn-primary" style="width:100%">Save page</button>
      </div>
      <div class="card">
        {!! f_image('hero_image', 'Header image', $p['hero_image']) !!}
        {!! f_image('team_image', 'Team photo (About layout)', $p['team_image']) !!}
      </div>
    </aside>
  </div>
</form>
@endsection
