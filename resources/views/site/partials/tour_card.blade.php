@php
$region = $t['region'] === 'tanzania' ? 'Tansania' : ($t['region'] === 'both' ? 'Sansibar & Tansania' : 'Sansibar');
@endphp
<article class="tour-card spot" data-slug="{{ $t['slug'] }}" data-price="{{ (float) ($t['from_price'] ?? 0) }}" data-title="{{ $t['title'] }}">
  <a class="tour-card-media" href="{!! url('touren/' . $t['slug']) !!}" tabindex="-1" aria-hidden="true">
    {!! picture($t['image'], $t['title'], 'thumb') !!}
    <span class="chip chip-glass">{!! icon($t['tour_type'] === 'safari' ? 'binoculars' : 'compass', 'icon icon-xs') !!}{!! $t['tour_type'] === 'safari' ? 'Safari' : 'Ausflug' !!}</span>
  </a>
  <div class="tour-card-body">
    <ul class="tour-card-facts">
      <li>{!! icon('pin', 'icon icon-xs') !!}<span>{{ $t['destination_name'] ?: $region }}</span></li>
      @if ($t['duration'])<li>{!! icon('clock', 'icon icon-xs') !!}<span>{{ $t['duration'] }}</span></li>@endif
    </ul>
    <h3 class="tour-card-title"><a href="{!! url('touren/' . $t['slug']) !!}">{{ $t['title'] }}</a></h3>
    <p class="tour-card-text">{{ $t['summary'] }}</p>
    <div class="tour-card-foot">
      <p class="price">@if ($t['from_price'])<small>ab</small> <strong>{{ money($t['from_price']) }}</strong> <small>p. P.</small>@else<strong class="on-request">Preis auf Anfrage</strong>@endif</p>
      <a class="tour-card-cta" href="{!! url('touren/' . $t['slug']) !!}" aria-label="Details: {{ $t['title'] }}">Details <span class="go">{!! icon('arrow-right', 'icon icon-xs') !!}</span></a>
    </div>
  </div>
</article>
