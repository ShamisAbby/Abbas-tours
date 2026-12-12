@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => $page['title'], 'intro' => $page['intro'], 'image' => $page['hero_image'], 'eyebrow' => $page['template'] === 'about' ? 'Über uns' : null])
<section class="section section-tight">
  @if ($page['template'] === 'about')
  <div class="container about-page">
    <div class="prose prose-lg">{!! $page['content'] !!}</div>
    @if ($page['team_image'])
    <figure class="team-photo">{!! picture($page['team_image'], 'Unser Team', 'full') !!}<figcaption>Unser Team</figcaption></figure>
    @endif
    @if (isset($destinations) && $destinations->isNotEmpty())
    <div class="section-head" style="margin-top:56px"><p class="eyebrow">Wo wir unterwegs sind</p><h2 class="h-display">Unsere Reiseziele</h2></div>
    <div class="dest-grid">
      @foreach ($destinations as $i => $d)
      <a class="dest-card" href="{!! url('reiseziele/' . $d['slug']) !!}">{!! picture($d['image'] ?: 'assets/img/scenes/' . (['stone-town', 'beach', 'savanna', 'ngorongoro'][$i % 4]) . '.jpg', $d['name'], 'thumb') !!}<span class="dest-body"><span class="dest-name">{{ $d['name'] }}</span></span></a>
      @endforeach
    </div>
    @endif
    <div class="cta-inline">
      <div><h2 class="sub-title">Lernen Sie uns kennen</h2><p>Schreiben Sie uns – wir beraten Sie persönlich zu Ihrer Reise.</p></div>
      <a class="btn btn-primary" href="{!! url('kontakt') !!}">Kontakt aufnehmen</a>
    </div>
  </div>
  @else
  <div class="container narrow"><div class="prose prose-lg{!! $page['template'] === 'legal' ? ' is-legal' : '' !!}">{!! $page['content'] !!}</div></div>
  @endif
</section>
@endsection
