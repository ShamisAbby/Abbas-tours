@php $d = $s['data'];
$tours = $s['tours']; @endphp
<section class="hero spot on-dark" aria-label="Willkommen" data-spot>
  <div class="hero-bg">{!! picture($s['image'] ?: 'assets/img/scenes/hero-zanzibar.jpg', '', 'full', 'aria-hidden="true"', true) !!}</div>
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
    @if (!empty($d['show_badge']))
    <a class="hero-badge" href="{{ route('booking.create') }}">
      <svg viewBox="0 0 120 120" aria-hidden="true"><defs><path id="badge-circle" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0"/></defs><text><textPath href="#badge-circle">JETZT BUCHEN • JETZT BUCHEN • JETZT BUCHEN •</textPath></text></svg>
      <span class="sr-only">Jetzt buchen</span>{!! icon('arrow-up-right') !!}
    </a>
    @endif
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
