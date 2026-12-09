@php
$cats = $categories->filter(fn ($c) => (int) $c->tour_count > 0)->values();
if ($cats->isEmpty()) {
    $cats = $categories->take(8);
}
$iconFor = fn (string $slug) => match (true) {
    str_contains($slug, 'boot') => 'boat', str_contains($slug, 'strand') => 'sun', str_contains($slug, 'natur') => 'leaf',
    str_contains($slug, 'safari') => 'binoculars', str_contains($slug, 'trekking') || str_contains($slug, 'berg') => 'mountain',
    str_contains($slug, 'spirit') => 'mosque', str_contains($slug, 'histor') => 'book', str_contains($slug, 'kultur') => 'heart', default => 'compass',
};
@endphp
<section class="section categories-section">
  <div class="container">
    <div class="section-head is-split">
      <div>
        @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
        <h2 class="h-display">{{ $s['title'] }}</h2>
      </div>
      @if ($s['subtitle'])<p class="section-lead">{{ $s['subtitle'] }}</p>@endif
    </div>
    <div class="cat-grid" data-expand>
      @foreach ($cats->take(6)->values() as $i => $c)
      <a class="cat-card spot on-dark reveal{!! $i === 0 ? ' is-large is-open' : '' !!}" href="{!! url($c['slug'] === 'spirituelle-reisen' ? 'spirituelle-reisen' : 'kategorie/' . $c['slug']) !!}">
        {!! picture($c['image'] ?: 'assets/img/scenes/' . (['beach', 'stone-town', 'savanna', 'dhow', 'kilimanjaro', 'spiritual', 'ngorongoro', 'spice'][$i % 8]) . '.jpg', '', 'thumb', 'aria-hidden="true"') !!}
        <span class="cat-icon">{!! icon($iconFor($c['slug'])) !!}</span>
        <span class="cat-name">{{ $c['name'] }}</span>
        <span class="cat-count">{!! (int) $c['tour_count'] !!} {!! (int) $c['tour_count'] === 1 ? 'Erlebnis' : 'Erlebnisse' !!}</span>
      </a>
      @endforeach
    </div>
  </div>
</section>
