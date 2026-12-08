@php $checks = $s['data']['checks'] ?? []; @endphp
<section class="section about-section">
  <div class="container about-grid">
    <div class="about-media reveal">
      <figure class="polaroid polaroid-back">{!! picture($s['image'] ?: 'assets/img/scenes/savanna.jpg', $s['data']['image_alt'] ?? 'Safari in Tansania', 'medium') !!}</figure>
      <figure class="polaroid polaroid-front">{!! picture($s['image_2'] ?: 'assets/img/scenes/dhow.jpg', $s['data']['image_2_alt'] ?? 'Dhau vor Sansibar', 'medium') !!}</figure>
      @if (($reviewStats['count'] ?? 0) > 0)
      <div class="rating-pill"><strong>{{ number_format((float) $reviewStats['average'], 1, ',', '') }}/5</strong><span class="stars" aria-hidden="true">{!! str_repeat(icon('star', 'icon icon-xs is-filled'), (int) round((float) $reviewStats['average'])) !!}</span><a href="{!! url('bewertungen') !!}">{!! (int) $reviewStats['count'] !!} Bewertungen</a></div>
      @endif
    </div>
    <div class="about-copy reveal">
      @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
      <h2 class="h-display">{{ $s['title'] }}</h2>
      @if ($checks)<ul class="check-row">@foreach ($checks as $c)<li>{!! icon('check', 'icon icon-sm') !!}{{ $c }}</li>@endforeach</ul>@endif
      <div class="prose">{!! $s['body'] !!}</div>
      @if ($s['button_label'])<a class="btn btn-primary" href="{{ link_url($s['button_url']) }}">{{ $s['button_label'] }}</a>@endif
    </div>
  </div>
</section>
