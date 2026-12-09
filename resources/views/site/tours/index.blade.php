@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => $meta['title'], 'eyebrow' => $meta['eyebrow'] ?? null, 'intro' => $meta['intro'] ?? null, 'image' => $meta['image'] ?? null])

<section class="section section-tight">
  <div class="container">
    @if (!empty($meta['spiritual']))
    <div class="note-card">
      {!! icon('mosque', 'icon icon-lg') !!}
      <div>
        <h2>Respektvoll reisen</h2>
        <p>Viele Stätten sind aktive Gotteshäuser. Wir besuchen sie außerhalb der Gebetszeiten und nur dort, wo Besucher willkommen sind. Schultern und Knie sollten bedeckt sein; in Moscheen tragen Frauen ein Kopftuch. Ihr Guide erklärt die Regeln vor Ort – Zugänge und Öffnungszeiten können sich kurzfristig ändern.</p>
      </div>
    </div>
    @endif

    <form class="filters" method="get" x-data @change="$el.requestSubmit()" data-flip-form>
      <label class="filter-search">{!! icon('search', 'icon icon-sm') !!}<input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Tour, Ort oder Stichwort suchen" aria-label="Suche"></label>
      @if (empty($fixed['category']))
      <span class="select"><select name="kategorie" aria-label="Kategorie"><option value="">Alle Kategorien</option>@foreach ($categories as $c)<option value="{{ $c['slug'] }}"{!! $filters['category'] === $c['slug'] ? ' selected' : '' !!}>{{ $c['name'] }}</option>@endforeach</select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      @endif
      <span class="select"><select name="reiseziel" aria-label="Reiseziel"><option value="">Alle Reiseziele</option>@foreach ($destinations as $d)<option value="{{ $d['slug'] }}"{!! $filters['destination'] === $d['slug'] ? ' selected' : '' !!}>{{ $d['name'] }}</option>@endforeach</select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      <span class="select"><select name="dauer" aria-label="Dauer"><option value="">Jede Dauer</option>@foreach (['halbtag' => 'Halbtag / Stunden', 'tag' => 'Ganztägig', 'mehrtaegig' => 'Mehrere Tage'] as $k => $l)<option value="{!! $k !!}"{!! $filters['duration'] === $k ? ' selected' : '' !!}>{!! $l !!}</option>@endforeach</select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      <span class="select"><select name="sortierung" aria-label="Sortierung"><option value="">Empfohlen</option><option value="beliebt"{!! $filters['sort'] === 'beliebt' ? ' selected' : '' !!}>Beliebteste</option><option value="name"{!! $filters['sort'] === 'name' ? ' selected' : '' !!}>Name A–Z</option></select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      <noscript><button class="btn btn-primary btn-sm">Filtern</button></noscript>
    </form>

    <p class="result-count" data-flip-count>{{ $tours->total() }} {{ $tours->total() === 1 ? 'Erlebnis' : 'Erlebnisse' }} gefunden @if (array_filter([$filters['q'], empty($fixed['category']) ? $filters['category'] : '', $filters['destination'], $filters['duration']])) · <a href="{{ url()->current() }}">Filter zurücksetzen</a>@endif</p>

    @if ($tours->isNotEmpty())
    <div class="tour-grid" data-flip-grid>
      @foreach ($tours as $t)@include('site.partials.tour_card', ['t' => $t])@endforeach
    </div>
    {{ $tours->links() }}
    @else
    <div class="empty-state">
      {!! icon('compass', 'icon icon-xl') !!}
      <h2>Keine passenden Erlebnisse gefunden</h2>
      <p>Ändern Sie die Filter – oder beschreiben Sie uns Ihren Wunsch. Wir stellen Ihnen gern eine individuelle Tour zusammen.</p>
      <button type="button" class="btn btn-primary" @click="openQuote()">Individuelles Angebot anfordern</button>
    </div>
    @endif
  </div>
</section>
@endsection
