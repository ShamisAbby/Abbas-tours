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
  <div class="coverflow" x-data="coverflow({!! count($list) !!})" @keydown.left="prev()" @keydown.right="next()" @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)" tabindex="0" aria-roledescription="Karussell" aria-label="Reiseziele">
    @foreach ($list as $i => $d)
    <a class="cover-card" href="{!! url('reiseziele/' . $d['slug']) !!}" :style="style({!! $i !!})" :class="{ 'is-active': active === {!! $i !!} }" @click="if (active !== {!! $i !!}) { $event.preventDefault(); active = {!! $i !!} }" :tabindex="active === {!! $i !!} ? 0 : -1">
      {!! picture($d['image'] ?: 'assets/img/scenes/' . $scenes[$i % count($scenes)] . '.jpg', $d['name'], 'medium') !!}
      <span class="cover-body">
        <span class="cover-name">{{ $d['name'] }}</span>
        <span class="cover-count">{!! (int) $d['tour_count'] > 0 ? '<span data-count="' . (int) $d['tour_count'] . '">' . (int) $d['tour_count'] . '</span>' . ((int) $d['tour_count'] === 1 ? ' Tour' : ' Touren') : e($d['region'] === 'tanzania' ? 'Tansania' : 'Sansibar') !!}</span>
        <span class="cover-arrow xbtn" aria-hidden="true"><span class="xbtn-icon">{!! icon('arrow-up-right') !!}</span><span class="xbtn-label">Ansehen</span></span>
      </span>
    </a>
    @endforeach
    <div class="cover-controls">
      <button type="button" class="circle-btn" @click="prev()" aria-label="Vorheriges Reiseziel">{!! icon('chevron-left') !!}</button>
      <button type="button" class="circle-btn is-brand" @click="next()" aria-label="Nächstes Reiseziel">{!! icon('chevron-right') !!}</button>
    </div>
  </div>
  @if ($s['button_label'])<div class="container is-center-text"><a class="btn btn-outline" href="{{ link_url($s['button_url']) }}">{{ $s['button_label'] }}</a></div>@endif
</section>
