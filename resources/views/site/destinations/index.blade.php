@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => 'Reiseziele', 'eyebrow' => 'Sansibar & Tansania', 'intro' => 'Von den Gassen Stone Towns bis in die Weiten der Serengeti – entdecken Sie die Orte, die wir mit Ihnen bereisen.'])
@foreach (array_filter(['Sansibar' => $zanzibar, 'Tansania (Festland)' => $tanzania], fn ($l) => $l->isNotEmpty()) as $label => $list)
<section class="section section-tight">
  <div class="container">
    <div class="section-head"><p class="eyebrow">{!! icon('map', 'icon icon-sm') !!}Region</p><h2 class="h-display">{{ $label }}</h2></div>
    <div class="dest-grid">
      @foreach ($list as $i => $d)
      <a class="dest-card reveal" href="{!! url('reiseziele/' . $d['slug']) !!}">
        {!! picture($d['image'] ?: 'assets/img/scenes/' . (['stone-town', 'beach', 'dhow', 'spice', 'savanna', 'ngorongoro', 'kilimanjaro'][$i % 7]) . '.jpg', $d['name'], 'thumb') !!}
        <span class="dest-body"><span class="dest-name">{{ $d['name'] }}</span><span class="dest-text">{{ str_limit($d['summary'], 90) }}</span><span class="dest-count">{!! (int) $d['tour_count'] !!} {!! (int) $d['tour_count'] === 1 ? 'Tour' : 'Touren' !!} {!! icon('arrow-up-right', 'icon icon-xs') !!}</span></span>
      </a>
      @endforeach
    </div>
  </div>
</section>
@endforeach
@endsection
