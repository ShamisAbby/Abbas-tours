@php
/** @var array $s — only approved reviews are shown; the section hides itself when there are none. */
if ($reviews->isEmpty()) {
    return;
}
@endphp
<section class="section reviews-section is-cream">
  <div class="container">
    <div class="section-head is-split">
      <div>
        @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
        <h2 class="h-display">{{ $s['title'] }}</h2>
      </div>
      <div class="section-head-side">
        @if ($reviewStats['count'] > 0)<p class="rating-big"><strong>{{ number_format((float) $reviewStats['average'], 1, ',', '') }}</strong>/5 <span>aus {!! (int) $reviewStats['count'] !!} Bewertungen</span></p>@endif
        <a class="link-underline" href="{!! url('bewertungen') !!}">Alle Bewertungen {!! icon('arrow-up-right', 'icon icon-xs') !!}</a>
      </div>
    </div>
    <div class="review-grid">
      @foreach ($reviews->take(3) as $rv)@include('site.partials.review_card', ['rv' => $rv])@endforeach
    </div>
  </div>
</section>
