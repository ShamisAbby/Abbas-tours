@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => 'Häufig gestellte Fragen', 'eyebrow' => 'Gut vorbereitet reisen', 'intro' => 'Antworten rund um Buchung, Bezahlung, Einreise und Ihre Zeit auf Sansibar und in Tansania.'])
<section class="section section-tight">
  <div class="container faq-layout">
    <nav class="faq-nav" aria-label="Themen">@foreach ($groups->keys() as $g)<a href="#{{ slugify($g) }}">{{ $g }}</a>@endforeach</nav>
    <div>
      @foreach ($groups as $g => $items)
      <div class="faq-group" id="{{ slugify($g) }}">
        <h2 class="sub-title">{{ $g }}</h2>
        <div class="accordion">
          @foreach ($items as $f)<div class="acc-item" x-data="{ open: false }" :class="{ 'is-open': open }"><button type="button" class="acc-q" :aria-expanded="open" @click="open = !open">{{ $f['question'] }}<span class="pm" aria-hidden="true"><i></i><i></i></span></button><div class="collapse" :class="{ 'is-open': open }"><div><div class="acc-body">{!! nl2br(e($f['answer'])) !!}</div></div></div></div>@endforeach
        </div>
      </div>
      @endforeach
      @if ($groups->isEmpty())<p>Derzeit sind keine Fragen hinterlegt.</p>@endif
      <div class="cta-inline"><div><h2 class="sub-title">Ihre Frage ist nicht dabei?</h2><p>Schreiben Sie uns – wir antworten gern persönlich.</p></div><a class="btn btn-primary" href="{!! url('kontakt') !!}">Frage stellen</a></div>
    </div>
  </div>
</section>
@endsection
