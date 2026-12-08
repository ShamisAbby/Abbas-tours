@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => $d['name'], 'eyebrow' => $d['region'] === 'tanzania' ? 'Tansania' : 'Sansibar', 'intro' => $d['summary'], 'image' => $d['image']])
<section class="section section-tight">
  <div class="container content-layout">
    <article class="prose prose-lg">{!! $d['description'] ?: '<p>' . e($d['summary']) . '</p>' !!}</article>
    <aside class="side-card">
      <h2 class="sub-title">Reise nach {{ $d['name'] }} planen</h2>
      <p>Sie möchten {{ $d['name'] }} erleben? Wir stellen Ihnen gern eine passende Tour zusammen.</p>
      <button type="button" class="btn btn-primary btn-block" @click="openQuote({{ json_encode($d['name']) }})">Angebot anfordern</button>
    </aside>
  </div>
  @if ($gallery)
  <div class="container"><div class="mini-gallery">@foreach ($gallery as $g)<figure>{!! picture($g, $d['name'], 'thumb') !!}</figure>@endforeach</div></div>
  @endif
</section>
@if ($tours->isNotEmpty())
<section class="section is-cream">
  <div class="container">
    <div class="section-head"><p class="eyebrow">Touren</p><h2 class="h-display">Erlebnisse in {{ $d['name'] }}</h2></div>
    <div class="tour-grid">@foreach ($tours as $t)@include('site.partials.tour_card', ['t' => $t])@endforeach</div>
  </div>
</section>
@endif
@endsection
