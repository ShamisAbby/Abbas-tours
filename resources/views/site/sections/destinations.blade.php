@php
$list = $destinations->take(9)->values();
if ($list->isEmpty()) {
    return;
}
$scenes = ['stone-town', 'beach', 'savanna', 'ngorongoro', 'kilimanjaro', 'dhow', 'spice', 'spiritual', 'hero-zanzibar'];
@endphp
<section class="section dest-section">
  <div class="container">
    <div class="section-head is-center">
      @if ($s['eyebrow'])<p class="eyebrow">{!! icon('map', 'icon icon-sm') !!}{{ $s['eyebrow'] }}</p>@endif
      <h2 class="h-display is-ink">{{ $s['title'] }}</h2>
      @if ($s['subtitle'])<p class="section-lead">{{ $s['subtitle'] }}</p>@endif
    </div>
  </div>
  <div class="coverflow" x-data="coverflow({!! count($list) !!})" @keydown.left.prevent="prev(true)" @keydown.right.prevent="next(true)" @mouseenter="hover = true" @mouseleave="hover = false" @focusin="hover = true" @focusout="hover = false" @pointerdown="down($event)" @pointerup="up($event)" @pointercancel="drag = null" @click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false }" tabindex="0" role="region" aria-roledescription="Karussell" aria-label="Reiseziele">
    <div class="cover-stage">
    @foreach ($list as $i => $d)
    <a class="cover-card" href="{!! url('reiseziele/' . $d['slug']) !!}" :style="style({!! $i !!})" :class="{ 'is-active': active === {!! $i !!} }" @click="if (active !== {!! $i !!}) { $event.preventDefault(); go({!! $i !!}, true) }" :tabindex="active === {!! $i !!} ? 0 : -1" :aria-hidden="Math.abs(delta({!! $i !!})) > 0 ? 'true' : 'false'" draggable="false">
      {!! picture($d['image'] ?: 'assets/img/scenes/' . $scenes[$i % count($scenes)] . '.jpg', $d['name'], 'medium', 'draggable="false"') !!}
      <span class="cover-tag">{{ $d['region'] === 'tanzania' ? 'Tansania' : 'Sansibar' }}</span>
      <span class="cover-mini">{{ $d['name'] }}</span>
      <span class="cover-body">
        <span class="cover-name">{{ $d['name'] }}</span>
        <span class="cover-count">{!! (int) $d['tour_count'] > 0 ? '<span data-count="' . (int) $d['tour_count'] . '">' . (int) $d['tour_count'] . '</span>' . ((int) $d['tour_count'] === 1 ? ' Tour' : ' Touren') : e($d['region'] === 'tanzania' ? 'Tansania' : 'Sansibar') !!}</span>
        <span class="cover-arrow xbtn" aria-hidden="true"><span class="xbtn-icon">{!! icon('arrow-up-right') !!}</span><span class="xbtn-label">Ansehen</span></span>
      </span>
    </a>
    @endforeach
    </div>
    <div class="cover-controls">
      <button type="button" class="circle-btn" @click="prev(true)" aria-label="Vorheriges Reiseziel">{!! icon('chevron-left') !!}</button>
      <div class="cover-dots" role="tablist" aria-label="Reiseziel wählen">
        @foreach ($list as $i => $d)<button type="button" role="tab" :aria-selected="active === {!! $i !!}" :class="{ 'is-on': active === {!! $i !!} }" @click="go({!! $i !!}, true)" aria-label="{{ $d['name'] }}"></button>@endforeach
      </div>
      <button type="button" class="circle-btn is-brand" @click="next(true)" aria-label="Nächstes Reiseziel">{!! icon('chevron-right') !!}</button>
    </div>
    <p class="cover-counter" aria-live="polite"><b x-text="String(active + 1).padStart(2, '0')"></b> / {{ str_pad((string) count($list), 2, '0', STR_PAD_LEFT) }}</p>
  </div>
  @if ($s['button_label'])<div class="container is-center-text"><a class="btn btn-outline" href="{{ link_url($s['button_url']) }}">{{ $s['button_label'] }}</a></div>@endif
</section>
