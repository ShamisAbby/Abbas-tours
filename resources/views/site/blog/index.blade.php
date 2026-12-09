@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => $cat ? $cat['name'] : 'Reiseblog', 'eyebrow' => 'Geschichten & Reisetipps', 'intro' => $cat['description'] ?? 'Reiseführer, Safari-Wissen und Kultur – alles, was Sie für Ihre Reise nach Sansibar und Tansania wissen sollten.'])
<section class="section section-tight">
  <div class="container">
    <div class="blog-toolbar">
      <nav class="pill-nav" aria-label="Blog-Kategorien" data-indicator>
        <a href="{!! url('blog') !!}"{!! !$cat ? ' class="is-active" aria-current="page"' : '' !!}>Alle</a>
        @foreach ($categories->where('n', '>', 0) as $c)<a href="{!! url('blog/kategorie/' . $c['slug']) !!}"{!! $cat && $cat['id'] === $c['id'] ? ' class="is-active" aria-current="page"' : '' !!}>{{ $c['name'] }}</a>@endforeach
      </nav>
      <form class="filter-search" method="get" role="search">{!! icon('search', 'icon icon-sm') !!}<input type="search" name="q" value="{{ $q }}" placeholder="Artikel durchsuchen" aria-label="Blog durchsuchen"></form>
    </div>

    @if ($featured)
    <article class="post-feature reveal">
      <a href="{!! url('blog/' . $featured['slug']) !!}" class="post-feature-img" tabindex="-1" aria-hidden="true">{!! picture($featured['image'] ?: 'assets/img/scenes/savanna.jpg', '', 'medium') !!}</a>
      <div class="post-feature-body">
        <p class="eyebrow">Empfohlen{!! $featured['category_name'] ? ' · ' . e($featured['category_name']) : '' !!}</p>
        <h2 class="post-feature-title"><a href="{!! url('blog/' . $featured['slug']) !!}">{{ $featured['title'] }}</a></h2>
        <p>{{ str_limit($featured['excerpt'] ?: $featured['content'], 220) }}</p>
        <p class="post-byline"><span class="avatar">{{ mb_substr($featured['author_name'] ?: 'R', 0, 1) }}</span><span class="author">{{ $featured['author_name'] ?: 'Redaktion' }}</span><span class="dot-sep"></span><time datetime="{{ substr((string) $featured['published_at'], 0, 10) }}">{{ de_date($featured['published_at']) }}</time><span class="dot-sep"></span>{!! reading_time($featured['content']) !!} Min.</p>
      </div>
    </article>
    @endif

    @if ($posts->isNotEmpty())
    <div class="post-grid">
      @foreach ($posts as $p)
      <article class="post-card reveal">
        <a class="post-card-img" href="{!! url('blog/' . $p['slug']) !!}" tabindex="-1" aria-hidden="true">{!! picture($p['image'] ?: 'assets/img/scenes/beach.jpg', '', 'thumb') !!}</a>
        <div class="post-card-body">
          <p class="post-meta-top">{!! $p['category_name'] ? e($p['category_name']) . ' · ' : '' !!}{!! reading_time($p['content']) !!} Min. Lesezeit</p>
          <h2 class="post-card-title"><a href="{!! url('blog/' . $p['slug']) !!}">{{ $p['title'] }}</a></h2>
          <p>{{ str_limit($p['excerpt'] ?: $p['content'], 140) }}</p>
          <p class="post-byline"><span class="avatar">{{ mb_substr($p['author_name'] ?: 'R', 0, 1) }}</span><span class="author">{{ $p['author_name'] ?: 'Redaktion' }}</span><span class="dot-sep"></span><time datetime="{{ substr((string) $p['published_at'], 0, 10) }}">{{ de_date($p['published_at']) }}</time></p>
        </div>
      </article>
      @endforeach
    </div>
    {{ $posts->links() }}
    @else
    <div class="empty-state">{!! icon('book', 'icon icon-xl') !!}<h2>Keine Artikel gefunden</h2><p>Versuchen Sie einen anderen Suchbegriff.</p></div>
    @endif
  </div>
</section>
@endsection
