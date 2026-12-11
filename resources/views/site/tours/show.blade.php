@extends('site.layout')
@section('whatsappMessage', 'Hallo, ich interessiere mich für „' . $tour['title'] . '“. ' . route('tours.show', $tour['slug']))

@section('content')
@php
$images = $tour->images;
$itinerary = $tour->itinerary;
$faqs = $tour->faqs;
$options = \App\Services\Pricing::options($tour);
$tiers = \App\Services\Pricing::tiers($tour);
$gallery = [];
if ($tour['image']) {
    $gallery[] = ['path' => $tour['image'], 'alt' => $tour['title']];
}
foreach ($images as $img) {
    if ($img['path'] !== $tour['image']) {
        $gallery[] = ['path' => $img['path'], 'alt' => $img['alt'] ?: $tour['title']];
    }
}
if (!$gallery) {
    $gallery[] = ['path' => 'assets/img/scenes/' . ($tour['tour_type'] === 'safari' ? 'savanna' : 'beach') . '.jpg', 'alt' => $tour['title']];
}
$highlights = lines_to_array($tour['highlights']);
$included = lines_to_array($tour['included']);
$excluded = lines_to_array($tour['excluded']);
$region = \App\Models\Tour::REGIONS[$tour['region']] ?? 'Sansibar';
$wa = whatsapp_link('Hallo, ich interessiere mich für „' . $tour['title'] . '“. ' . route('tours.show', $tour['slug']));
$bookUrl = route('booking.create', ['tour' => $tour['slug']]);
@endphp
<section class="tour-hero">
  <div class="container">
    <nav class="breadcrumbs is-dark" aria-label="Brotkrumen">
      <a href="{!! url('/') !!}">Startseite</a><span>/</span>
      <a href="{!! url($tour['tour_type'] === 'safari' ? 'safaris' : 'ausfluege') !!}">{!! $tour['tour_type'] === 'safari' ? 'Safaris' : 'Ausflüge' !!}</a><span>/</span>
      <span aria-current="page">{{ str_limit($tour['title'], 50) }}</span>
    </nav>
    <div class="tour-head">
      <div>
        <p class="eyebrow">{{ $tour['category_name'] ?: ($tour['tour_type'] === 'safari' ? 'Safari' : 'Ausflug') }}</p>
        <h1 class="tour-title">{{ $tour['title'] }}</h1>
        <ul class="tour-facts">
          <li>{!! icon('pin', 'icon icon-sm') !!}{{ $tour['destination_name'] ?: $region }}</li>
          @if ($tour['duration'])<li>{!! icon('clock', 'icon icon-sm') !!}{{ $tour['duration'] }}</li>@endif
          <li>{!! icon('users', 'icon icon-sm') !!}{!! (int) $tour['min_participants'] !!}–{!! (int) $tour['max_participants'] !!} Personen</li>
          <li>{!! icon('shield', 'icon icon-sm') !!}Privat geführt</li>
        </ul>
      </div>
    </div>

    <div class="gallery gallery-{!! min(count($gallery), 5) !!}" x-data="lightbox({{ json_encode(array_map(fn ($g) => ['src' => media_url($g['path']), 'alt' => $g['alt']], $gallery)) }})">
      @foreach (array_slice($gallery, 0, 5) as $i => $g)
      <button type="button" class="gallery-item{!! $i === 0 ? ' is-main' : '' !!}" @click="show({!! $i !!})" aria-label="Bild {!! $i + 1 !!} vergrößern">{!! picture($g['path'], $g['alt'], $i === 0 ? 'medium' : 'thumb', '', $i === 0) !!}@if ($i === 4 && count($gallery) > 5)<span class="gallery-more">+{!! count($gallery) - 5 !!} Fotos</span>@endif</button>
      @endforeach
      <div class="lightbox" x-show="open" x-cloak x-transition.opacity @keydown.left.window="open && prev()" @keydown.right.window="open && next()" role="dialog" aria-modal="true" aria-label="Bildergalerie">
        <button type="button" class="lightbox-close" @click="open = false" aria-label="Schließen">{!! icon('close') !!}</button>
        <button type="button" class="lightbox-nav is-prev" @click="prev()" aria-label="Vorheriges Bild">{!! icon('chevron-left') !!}</button>
        <figure><img :src="items[index].src" :alt="items[index].alt" :style="`transform: translateX(${shift}px); opacity: ${shift ? 0 : 1}`"><figcaption x-text="`${index + 1} / ${items.length}`"></figcaption></figure>
        <button type="button" class="lightbox-nav is-next" @click="next()" aria-label="Nächstes Bild">{!! icon('chevron-right') !!}</button>
      </div>
    </div>
  </div>
</section>

<section class="section section-tight">
  <div class="container tour-layout">
    <div class="tour-main">
      <nav class="tour-tabs" aria-label="Abschnitte" data-indicator data-spy>
        <a href="#ueberblick">Überblick</a>
        @if ($itinerary->isNotEmpty())<a href="#reiseverlauf">Reiseverlauf</a>@endif
        <a href="#leistungen">Leistungen</a>
        <a href="#preise">Preise</a>
        @if ($faqs->isNotEmpty())<a href="#fragen">Fragen</a>@endif
      </nav>

      <div id="ueberblick" class="tour-block">
        <h2 class="block-title">Überblick</h2>
        @if ($tour['summary'] && ! str_contains(preg_replace('/\s+/', ' ', strip_tags((string) $tour['description'])), trim($tour['summary'])))<p class="lead">{{ $tour['summary'] }}</p>@endif
        <div class="prose">{!! $tour['description'] !!}</div>
      </div>

      @if ($highlights)
      <div class="tour-block">
        <h2 class="block-title">Highlights</h2>
        <ul class="highlight-list">@foreach ($highlights as $h)<li>{!! icon('sparkle', 'icon icon-sm') !!}{{ $h }}</li>@endforeach</ul>
      </div>
      @endif

      @if ($tour['departure_info'])
      <div class="tour-block">
        <h2 class="block-title">Abfahrt & Treffpunkt</h2>
        <div class="info-box">{!! icon('route', 'icon icon-lg') !!}<p>{!! nl2br(e($tour['departure_info'])) !!}</p></div>
      </div>
      @endif

      @if ($itinerary->isNotEmpty())
      <div id="reiseverlauf" class="tour-block">
        <h2 class="block-title">Reiseverlauf</h2>
        <ol class="timeline">
          @foreach ($itinerary->values() as $i => $day)
          <li x-data="{ open: {!! $i === 0 ? 'true' : 'false' !!} }" :class="{ 'is-open': open }">
            <button type="button" class="timeline-head" @click="open = !open" :aria-expanded="open">
              <span class="timeline-day">{!! count($itinerary) > 1 && preg_match('/Tag/', (string) $tour['duration']) ? 'Tag ' . (int) $day['day_number'] : str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) !!}</span>
              <span class="timeline-title">{{ $day['title'] }}</span><span class="pm" aria-hidden="true"><i></i><i></i></span>
            </button>
            <div class="collapse" :class="{ 'is-open': open }"><div><div class="timeline-body"><p>{!! nl2br(e($day['description'])) !!}</p></div></div></div>
          </li>
          @endforeach
        </ol>
      </div>
      @endif

      <div id="leistungen" class="tour-block">
        <h2 class="block-title">Leistungen</h2>
        <div class="incl-grid">
          <div><h3>Inklusive</h3><ul class="incl">@foreach ($included ?: ['Details auf Anfrage'] as $x)<li>{!! icon('check', 'icon icon-sm') !!}{{ $x }}</li>@endforeach</ul></div>
          <div><h3>Nicht inklusive</h3><ul class="excl">@foreach ($excluded ?: ['Details auf Anfrage'] as $x)<li>{!! icon('x', 'icon icon-sm') !!}{{ $x }}</li>@endforeach</ul></div>
        </div>
      </div>

      <div id="preise" class="tour-block">
        <h2 class="block-title">Preise</h2>
        @if ($tour['pricing_mode'] === 'group_tiers' && $tiers)
        <p>Der Preis richtet sich nach der Gruppengröße – je mehr Teilnehmer, desto günstiger pro Person.</p>
        <div class="table-wrap">
          <table class="price-table">
            <thead><tr><th>Teilnehmer</th><th>{!! $tour['tier_price_type'] === 'per_group' ? 'Preis für die Gruppe' : 'Preis pro Person' !!}</th></tr></thead>
            <tbody>@foreach ($tiers as $tr)<tr><td>{!! (int) $tr['min_people'] !!}{!! $tr['max_people'] === null ? ' und mehr' : ((int) $tr['max_people'] !== (int) $tr['min_people'] ? '–' . (int) $tr['max_people'] : '') !!} {!! ((int) $tr['min_people'] === 1 && (int) $tr['max_people'] === 1) ? 'Person' : 'Personen' !!}</td><td><strong>{{ money($tr['price']) }}</strong></td></tr>@endforeach</tbody>
          </table>
        </div>
        @elseif ($tour['pricing_mode'] === 'per_person' && $tour['base_price'] > 0)
        <p class="price-line"><strong>{{ money($tour['base_price']) }}</strong> pro Person</p>
        @else
        <p class="price-line"><strong>Preis auf Anfrage</strong></p>
        <p>Für dieses Erlebnis erstellen wir Ihnen ein persönliches Angebot – abhängig von Reisedatum, Gruppengröße und Wünschen.</p>
        @endif
        @if ($tour['price_notes'])<p class="muted small">{!! nl2br(e($tour['price_notes'])) !!}</p>@endif
        @if ($options)
        <h3 class="sub-title">Zusatzoptionen</h3>
        <ul class="option-list">
          @foreach ($options as $o)<li><span><strong>{{ $o['name'] }}</strong>@if ($o['description'])<small>{{ $o['description'] }}</small>@endif</span><span class="option-price">{!! (float) $o['price'] > 0 ? '+ ' . e(money($o['price'])) . ($o['price_type'] === 'per_person' ? ' p. P.' : ' pro Buchung') : 'inklusive' !!}</span></li>@endforeach
        </ul>
        @endif
      </div>

      @if ($tour['practical_info'])
      <div class="tour-block">
        <h2 class="block-title">Praktische Informationen</h2>
        <div class="prose">{!! $tour['practical_info'] !!}</div>
      </div>
      @endif

      @if ($faqs->isNotEmpty())
      <div id="fragen" class="tour-block">
        <h2 class="block-title">Häufige Fragen</h2>
        <div class="accordion">
          @foreach ($faqs as $f)
          <div class="acc-item" x-data="{ open: false }" :class="{ 'is-open': open }"><button type="button" class="acc-q" :aria-expanded="open" @click="open = !open">{{ $f['question'] }}<span class="pm" aria-hidden="true"><i></i><i></i></span></button><div class="collapse" :class="{ 'is-open': open }"><div><div class="acc-body">{!! nl2br(e($f['answer'])) !!}</div></div></div></div>
          @endforeach
        </div>
      </div>
      @endif

      <div class="tour-cta">
        <div><h2>Noch Fragen zu dieser Reise?</h2><p>Wir beraten Sie persönlich und stellen Ihnen ein unverbindliches Angebot zusammen.</p></div>
        <div class="tour-cta-actions">
          <button type="button" class="btn btn-primary" @click="openQuote({{ json_encode($tour['title']) }})">Angebot anfordern</button>
          @if ($wa)<a class="btn btn-wa" href="{{ $wa }}" target="_blank" rel="noopener">{!! icon('whatsapp', 'icon icon-sm') !!} WhatsApp</a>@endif
        </div>
      </div>

      @if ($reviews->isNotEmpty())
      <div class="tour-block">
        <h2 class="block-title">Bewertungen</h2>
        <div class="review-grid is-two">@foreach ($reviews as $rv)@include('site.partials.review_card', ['rv' => $rv])@endforeach</div>
      </div>
      @endif
    </div>

    <aside class="tour-aside">
      <div class="book-card spot">
        <p class="book-price">
          @if ($tour['from_price'])<small>ab</small> <strong>{{ money($tour['from_price']) }}</strong> <small>pro Person</small>@else<strong>Preis auf Anfrage</strong>@endif
        </p>
        <ul class="book-facts">
          @if ($tour['duration'])<li>{!! icon('clock', 'icon icon-sm') !!}<span>Dauer</span><strong>{{ $tour['duration'] }}</strong></li>@endif
          <li>{!! icon('pin', 'icon icon-sm') !!}<span>Region</span><strong>{{ $region }}</strong></li>
          <li>{!! icon('users', 'icon icon-sm') !!}<span>Gruppe</span><strong>{!! (int) $tour['min_participants'] !!}–{!! (int) $tour['max_participants'] !!} Pers.</strong></li>
        </ul>
        <a class="btn btn-primary btn-block" href="{{ $bookUrl }}">Jetzt unverbindlich anfragen</a>
        <button type="button" class="btn btn-outline btn-block" @click="openQuote({{ json_encode($tour['title']) }})">Angebot anfordern</button>
        @if ($wa)<a class="btn btn-wa btn-block" href="{{ $wa }}" target="_blank" rel="noopener">{!! icon('whatsapp', 'icon icon-sm') !!} Frage per WhatsApp</a>@endif
        <ul class="book-trust"><li>{!! icon('check', 'icon icon-xs') !!}Kostenlose &amp; unverbindliche Anfrage</li><li>{!! icon('check', 'icon icon-xs') !!}Privat geführt – nur Ihre Gruppe</li><li>{!! icon('check', 'icon icon-xs') !!}Persönliche Bestätigung durch uns</li></ul>
        <p class="book-note">{!! icon('info', 'icon icon-xs') !!} Verbindlich wird eine Buchung erst nach unserer Bestätigung.</p>
      </div>
    </aside>
  </div>
</section>

@if ($related->isNotEmpty())
<section class="section is-cream">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Das könnte Ihnen auch gefallen</p><h2 class="h-display">Ähnliche Erlebnisse</h2></div>
    <div class="tour-grid">@foreach ($related as $t)@include('site.partials.tour_card', ['t' => $t])@endforeach</div>
  </div>
</section>
@endif

<div class="mobile-book-bar">
  <p>@if ($tour['from_price'])<small>ab</small> <strong>{{ money($tour['from_price']) }}</strong>@else<strong>Preis auf Anfrage</strong>@endif</p>
  <a class="btn btn-primary btn-sm" href="{{ $bookUrl }}">Anfragen</a>
</div>
@endsection
