<figure class="review-card spot">
  <div class="stars" aria-label="{!! (int) $rv['rating'] !!} von 5 Sternen">@for ($i = 1; $i <= 5; $i++){!! icon('star', 'icon icon-sm' . ($i <= (int) $rv['rating'] ? ' is-filled' : '')) !!}@endfor</div>
  @if ($rv['title'])<h3 class="review-title">{{ $rv['title'] }}</h3>@endif
  <blockquote>{!! nl2br(e(str_limit($rv['body'], 420))) !!}</blockquote>
  <figcaption>
    <span class="avatar">{{ mb_strtoupper(mb_substr($rv['name'], 0, 1)) }}</span>
    <span><strong>{{ $rv['name'] }}</strong><small>{{ trim(($rv['country'] ?? '') . (($rv['tour_title'] ?? '') ? ' · ' . $rv['tour_title'] : ''), ' ·') }}</small></span>
  </figcaption>
</figure>
