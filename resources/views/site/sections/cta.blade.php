<section class="cta-band">
  <div class="cta-bg">{!! picture($s['image'] ?: 'assets/img/scenes/kilimanjaro.jpg', '', 'full', 'aria-hidden="true"') !!}</div>
  <div class="container cta-inner reveal">
    @if ($s['eyebrow'])<p class="eyebrow eyebrow-light">{{ $s['eyebrow'] }}</p>@endif
    <h2 class="h-display is-light">{{ $s['title'] }}</h2>
    @if ($s['subtitle'])<p class="cta-text">{{ $s['subtitle'] }}</p>@endif
    <div class="cta-actions">
      <button type="button" class="btn btn-primary" @click="openQuote()">{{ $s['button_label'] ?: 'Angebot anfordern' }}</button>
      <a class="btn btn-ghost-light" href="{!! url('buchen') !!}">Direkt anfragen</a>
      @if ($wa = whatsapp_link('Hallo, ich möchte eine Reise planen.'))<a class="btn btn-ghost-light" href="{{ $wa }}" target="_blank" rel="noopener">{!! icon('whatsapp', 'icon icon-sm') !!} WhatsApp</a>@endif
    </div>
  </div>
</section>
