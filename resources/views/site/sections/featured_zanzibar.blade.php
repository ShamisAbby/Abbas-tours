@php
if ($s->tours->isEmpty()) {
    return;
}
@endphp
<section class="section featured-section{!! $s['section_key'] === 'featured_safaris' ? ' is-cream' : '' !!}">
  <div class="container">
    <div class="section-head is-split">
      <div>
        @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
        <h2 class="h-display">{{ $s['title'] }}</h2>
      </div>
      <div class="section-head-side">
        @if ($s['subtitle'])<p class="section-lead">{{ $s['subtitle'] }}</p>@endif
        @if ($s['button_label'])<a class="link-underline" href="{{ link_url($s['button_url']) }}">{{ $s['button_label'] }} {!! icon('arrow-up-right', 'icon icon-xs') !!}</a>@endif
      </div>
    </div>
    <div class="card-slider" x-data="slider({ autoplay: 3000, mobileOnly: true })" @mouseenter="pause()" @mouseleave="resume()">
      <div class="card-track" x-ref="track" @scroll.debounce.60ms="sync()" @touchstart.passive="pause()" @touchend.passive="resume(6000)">
        @foreach ($s['tours'] as $t)<div class="card-slide">@include('site.partials.tour_card', ['t' => $t])</div>@endforeach
      </div>
      <div class="slider-controls">
        <div class="dots" role="tablist"><template x-for="i in count" :key="i"><button type="button" class="dot" :class="{ 'is-active': i - 1 === index }" @click="go(i - 1)" :aria-label="`Karte ${i}`"></button></template></div>
        <div class="arrows">
          <button type="button" class="circle-btn" @click="prev()" aria-label="Zurück">{!! icon('chevron-left') !!}</button>
          <button type="button" class="circle-btn is-brand" @click="next()" aria-label="Weiter">{!! icon('chevron-right') !!}</button>
        </div>
      </div>
    </div>
  </div>
</section>
