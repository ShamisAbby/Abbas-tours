@php $d = $s['data'];
$tours = $s['tours']; @endphp
<section class="hero spot on-dark" aria-label="Willkommen" data-spot>
  @php
    $slides = array_values(array_filter(array_merge([$s['image'] ?: 'assets/img/scenes/hero-zanzibar.jpg'], array_map(fn ($x) => is_array($x) ? ($x['path'] ?? '') : (string) $x, (array) ($d['slides'] ?? [])))));
    // Nothing chosen in the admin yet: fade through a few real photos instead of a single picture.
    if (! $s['image'] && count($slides) === 1) {
        $slides = ['assets/img/scenes/hero-zanzibar.jpg', 'assets/img/scenes/beach.jpg', 'assets/img/scenes/safari-balloon.jpg', 'assets/img/scenes/kilimanjaro.jpg'];
    }
  @endphp
  <div class="hero-bg" @if (count($slides) > 1) x-data="heroSlides({{ count($slides) }})" @endif>
    @foreach ($slides as $i => $path)
    {!! picture($path, '', 'full', 'aria-hidden="true" class="hero-slide' . ($i === 0 ? ' is-on' : '') . '"' . (count($slides) > 1 ? ' :class="{ \'is-on\': cur === ' . $i . ' }"' : ''), $i === 0) !!}
    @endforeach
  </div>
  <div class="container hero-inner">
    <div class="hero-copy">
      @if ($s['eyebrow'])<p class="eyebrow eyebrow-light">{!! icon('sun', 'icon icon-sm') !!}{{ $s['eyebrow'] }}</p>@endif
      <h1 class="hero-title">{!! nl2br(e($s['title'])) !!}</h1>
      @if ($s['subtitle'])<p class="hero-text">{{ $s['subtitle'] }}</p>@endif
      <div class="hero-actions">
        @if ($s['button_label'])<a class="btn btn-light" href="{{ link_url($s['button_url']) }}">{{ $s['button_label'] }}</a>@endif
        @if (!empty($d['secondary_label']))<button type="button" class="btn btn-ghost-light" @click="openQuote()">{{ $d['secondary_label'] }}</button>@endif
      </div>
    </div>
  </div>
  @if ($tours->isNotEmpty())
  <div class="hero-tours" x-data="slider({ autoplay: 5000 })">
    <div class="hero-tours-track" x-ref="track" @scroll.debounce.60ms="sync()">
      @foreach ($tours as $t)
      <article class="hero-tour">
        <a href="{!! url('touren/' . $t['slug']) !!}" class="hero-tour-img" tabindex="-1" aria-hidden="true">{!! picture($t['image'], $t['title'], 'thumb') !!}</a>
        <div class="hero-tour-body">
          <p class="hero-tour-meta">{!! icon('pin', 'icon icon-xs') !!}{{ $t['destination_name'] ?: ($t['region'] === 'tanzania' ? 'Tansania' : 'Sansibar') }}</p>
          <h2 class="hero-tour-title"><a href="{!! url('touren/' . $t['slug']) !!}">{{ $t['title'] }}</a></h2>
          <div class="hero-tour-foot">
            <span>{!! $t['from_price'] ? 'ab ' . e(money($t['from_price'])) : 'Preis auf Anfrage' !!}</span>
            <a class="btn btn-light btn-xs" href="{!! url('touren/' . $t['slug']) !!}">Details</a>
          </div>
        </div>
      </article>
      @endforeach
    </div>
    <div class="hero-tours-controls">
      <div class="progress"><span :style="`width:${progress}%`"></span></div>
      <button type="button" class="circle-btn" @click="prev()" aria-label="Vorherige Tour">{!! icon('chevron-left') !!}</button>
      <button type="button" class="circle-btn is-brand" @click="next()" aria-label="Nächste Tour">{!! icon('chevron-right') !!}</button>
    </div>
  </div>
  @endif
</section>
