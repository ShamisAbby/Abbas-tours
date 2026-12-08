@php
if ($posts->isEmpty()) {
    return;
}
$lead = $posts->first();
$rest = $posts->slice(1, 3);
@endphp
<section class="section blog-section">
  <div class="container">
    <div class="section-head is-split">
      <div>
        @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
        <h2 class="h-display">{!! nl2br(e($s['title'])) !!}</h2>
      </div>
      <div class="section-head-side">
        @if ($s['subtitle'])<p class="section-lead">{{ $s['subtitle'] }}</p>@endif
        @if ($s['button_label'])<a class="link-underline" href="{{ link_url($s['button_url']) }}">{{ $s['button_label'] }} {!! icon('arrow-up-right', 'icon icon-xs') !!}</a>@endif
      </div>
    </div>
    <div class="blog-grid">
      <article class="post-lead reveal">
        <a href="{!! url('blog/' . $lead['slug']) !!}" class="post-lead-link">
          {!! picture($lead['image'] ?: 'assets/img/scenes/savanna.jpg', $lead['image_alt'] ?: $lead['title'], 'medium') !!}
          <span class="post-lead-body">
            <span class="post-meta-top">{!! reading_time($lead['content']) !!} Min. Lesezeit</span>
            <span class="post-lead-title">{{ $lead['title'] }}</span>
            <span class="post-byline"><span class="avatar">{{ mb_substr($lead['author_name'] ?: 'R', 0, 1) }}</span><span class="author">{{ $lead['author_name'] ?: 'Redaktion' }}</span><span class="dot-sep"></span><time datetime="{{ substr((string) $lead['published_at'], 0, 10) }}">{{ de_date($lead['published_at']) }}</time></span>
          </span>
        </a>
      </article>
      <div class="post-list">
        @foreach ($rest as $p)
        <article class="post-row reveal">
          <a class="post-row-img" href="{!! url('blog/' . $p['slug']) !!}" tabindex="-1" aria-hidden="true">{!! picture($p['image'] ?: 'assets/img/scenes/beach.jpg', '', 'thumb') !!}</a>
          <div>
            <p class="post-meta-top">{!! reading_time($p['content']) !!} Min. Lesezeit</p>
            <h3 class="post-row-title"><a href="{!! url('blog/' . $p['slug']) !!}">{{ $p['title'] }}</a></h3>
            <p class="post-byline"><span class="avatar">{{ mb_substr($p['author_name'] ?: 'R', 0, 1) }}</span><span class="author">{{ $p['author_name'] ?: 'Redaktion' }}</span><span class="dot-sep"></span><time datetime="{{ substr((string) $p['published_at'], 0, 10) }}">{{ de_date($p['published_at']) }}</time></p>
          </div>
        </article>
        @endforeach
      </div>
    </div>
  </div>
</section>
