@php $items = $s['data']['items'] ?? []; @endphp
<section class="section why-section">
  <div class="container why-grid">
    <div class="why-media reveal">
      <div class="why-img why-img-a">{!! picture($s['image'] ?: 'assets/img/scenes/ngorongoro.jpg', $s['data']['image_alt'] ?? '', 'medium') !!}</div>
      <div class="why-img why-img-b">{!! picture($s['image_2'] ?: 'assets/img/scenes/stone-town.jpg', $s['data']['image_2_alt'] ?? '', 'medium') !!}</div>
    </div>
    <div class="why-copy reveal">
      @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
      <h2 class="h-display">{{ $s['title'] }}</h2>
      @if ($s['subtitle'])<p class="section-lead">{{ $s['subtitle'] }}</p>@endif
      <div class="feature-grid">
        @foreach ($items as $it)
        <div class="feature spot">
          <span class="feature-icon">{!! icon($it['icon'] ?? 'check', 'icon icon-lg') !!}</span>
          <h3 class="feature-title">{{ $it['title'] ?? '' }}</h3>
          <p>{{ $it['text'] ?? '' }}</p>
        </div>
        @endforeach
      </div>
    </div>
  </div>
</section>
