@extends('site.layout')

@section('content')
@php
$shareUrl = rawurlencode(url('blog/' . $post['slug']));
$shareText = rawurlencode($post['title']);
@endphp
@if ($preview)<div class="preview-bar">Vorschau – dieser Artikel ist {!! $post['status'] === 'published' ? 'veröffentlicht' : 'noch nicht öffentlich' !!}. <a href="{!! url('admin/blog/' . $post['id'] . '/edit') !!}">Zurück zum Editor</a></div>@endif
<article>
  <header class="article-hero">
    <div class="container narrow">
      <nav class="breadcrumbs is-dark" aria-label="Brotkrumen"><a href="{!! url('/') !!}">Startseite</a><span>/</span><a href="{!! url('blog') !!}">Blog</a>@if ($post['category_name'])<span>/</span><a href="{!! url('blog/kategorie/' . $post['category_slug']) !!}">{{ $post['category_name'] }}</a>@endif</nav>
      <h1 class="article-title">{{ $post['title'] }}</h1>
      <p class="post-byline"><span class="avatar">{{ mb_substr($post['author_name'] ?: 'R', 0, 1) }}</span><span class="author">{{ $post['author_name'] ?: 'Redaktion' }}</span><span class="dot-sep"></span><time datetime="{{ substr((string) ($post['published_at'] ?: $post['created_at']), 0, 10) }}">{{ de_date($post['published_at'] ?: $post['created_at']) }}</time><span class="dot-sep"></span>{!! reading_time($post['content']) !!} Min. Lesezeit</p>
    </div>
    @if ($post['image'])<div class="container"><figure class="article-image">{!! picture($post['image'], $post['image_alt'] ?: $post['title'], 'full', '', true) !!}</figure></div>@endif
  </header>
  <div class="container narrow">
    @if ($post['excerpt'])<p class="lead">{{ $post['excerpt'] }}</p>@endif
    <div class="prose prose-lg">{!! $post['content'] !!}</div>
    <footer class="article-foot">
      @if ($post->tags->isNotEmpty())<div class="tags">@foreach ($post->tags as $t)<a href="{!! url('blog?tag=' . $t['slug']) !!}">#{{ $t['name'] }}</a>@endforeach</div>@endif
      <div class="share">
        <span>Teilen:</span>
        <a href="https://wa.me/?text={!! $shareText !!}%20{!! $shareUrl !!}" target="_blank" rel="noopener" aria-label="Per WhatsApp teilen">{!! icon('whatsapp') !!}</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u={!! $shareUrl !!}" target="_blank" rel="noopener" aria-label="Auf Facebook teilen">{!! icon('facebook') !!}</a>
        <a href="mailto:?subject={!! $shareText !!}&amp;body={!! $shareUrl !!}" aria-label="Per E-Mail teilen">{!! icon('mail') !!}</a>
        <button type="button" @click="navigator.clipboard && navigator.clipboard.writeText('{{ url('blog/' . $post['slug']) }}'); copied = true; setTimeout(() => copied = false, 2000)" aria-label="Link kopieren">{!! icon('link') !!}</button>
        <span class="muted small" x-show="copied" x-cloak>Link kopiert</span>
      </div>
    </footer>
    <div class="cta-inline">
      <div><h2 class="sub-title">Lust auf Sansibar & Tansania?</h2><p>Wir planen Ihre privaten Ausflüge und Safaris – persönlich und auf Deutsch.</p></div>
      <button type="button" class="btn btn-primary" @click="openQuote()">Angebot anfordern</button>
    </div>
  </div>
</article>
@if ($related->isNotEmpty())
<section class="section is-cream">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Weiterlesen</p><h2 class="h-display">Ähnliche Artikel</h2></div>
    <div class="post-grid">
      @foreach ($related as $p)
      <article class="post-card">
        <a class="post-card-img" href="{!! url('blog/' . $p['slug']) !!}" tabindex="-1" aria-hidden="true">{!! picture($p['image'] ?: 'assets/img/scenes/beach.jpg', '', 'thumb') !!}</a>
        <div class="post-card-body"><p class="post-meta-top">{!! reading_time($p['content']) !!} Min. Lesezeit</p><h3 class="post-card-title"><a href="{!! url('blog/' . $p['slug']) !!}">{{ $p['title'] }}</a></h3></div>
      </article>
      @endforeach
    </div>
  </div>
</section>
@endif
@endsection
