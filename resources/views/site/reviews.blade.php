@extends('site.layout')

@section('content')
@include('site.partials.page_hero', ['title' => 'Bewertungen', 'eyebrow' => 'Erfahrungen unserer Gäste', 'intro' => 'Echte Erfahrungen von Reisenden. Jede Bewertung wird vor der Veröffentlichung geprüft.'])
<section class="section section-tight">
  <div class="container reviews-layout">
    <div>
      @if ($stats['count'] > 0)
      <p class="rating-big"><strong>{{ number_format((float) $stats['average'], 1, ',', '') }}</strong>/5 <span>aus {!! (int) $stats['count'] !!} geprüften Bewertungen</span></p>
      <div class="review-grid is-two">@foreach ($reviews as $rv)@include('site.partials.review_card', ['rv' => $rv])@endforeach</div>
      @else
      <div class="empty-state">{!! icon('star', 'icon icon-xl') !!}<h2>Noch keine Bewertungen veröffentlicht</h2><p>Sie waren bereits mit uns unterwegs? Wir freuen uns über Ihre Erfahrung.</p></div>
      @endif
    </div>
    <aside>
      <form class="card form-card" method="post" action="{!! url('bewertungen') !!}" x-data="{ rating: {!! (int) old('rating', 5) !!} }">
        @csrf{!! form_guard() !!}
        <h2 class="sub-title">Bewertung schreiben</h2>
        <div class="field"><span>Ihre Bewertung *</span>
          <div class="rating-input" role="radiogroup" aria-label="Sterne">
            @for ($i = 1; $i <= 5; $i++)<label :class="{ 'is-on': rating >= {!! $i !!} }"><input type="radio" name="rating" value="{!! $i !!}" x-model.number="rating" {!! (int) old('rating', 5) === $i ? 'checked' : '' !!}>{!! icon('star') !!}<span class="sr-only">{!! $i !!} Sterne</span></label>@endfor
          </div>
        </div>
        <label class="field"><span>Name *</span><input name="name" required maxlength="120" value="{{ old('name') }}"><small class="field-error">{{ error_for('name') }}</small></label>
        <label class="field"><span>E-Mail * <small>(wird nicht veröffentlicht)</small></span><input type="email" name="email" required value="{{ old('email') }}"><small class="field-error">{{ error_for('email') }}</small></label>
        <label class="field"><span>Land</span><input name="country" maxlength="80" value="{{ old('country') }}"></label>
        @if ($tours->isNotEmpty())<label class="field"><span>Tour</span><span class="select"><select name="tour_id"><option value="">Allgemein</option>@foreach ($tours as $t)<option value="{!! (int) $t['id'] !!}"{!! (int) old('tour_id') === (int) $t['id'] ? ' selected' : '' !!}>{{ $t['title'] }}</option>@endforeach</select>{!! icon('chevron-down', 'icon icon-xs') !!}</span></label>@endif
        <label class="field"><span>Reisezeit</span><input name="travel_month" maxlength="20" placeholder="z. B. März 2026" value="{{ old('travel_month') }}"></label>
        <label class="field"><span>Titel</span><input name="title" maxlength="200" value="{{ old('title') }}"></label>
        <label class="field"><span>Ihre Erfahrung *</span><textarea name="body" rows="5" required minlength="20" maxlength="3000">{{ old('body') }}</textarea><small class="field-error">{{ error_for('body') }}</small></label>
        <label class="check"><input type="checkbox" name="consent" value="1" required> <span>Ich bin einverstanden, dass meine Bewertung mit Vornamen und Land veröffentlicht wird (<a href="{!! url('datenschutz') !!}">Datenschutz</a>). *</span></label>
        <small class="field-error">{{ error_for('consent') }}</small>
        <button class="btn btn-primary btn-block">Bewertung senden</button>
      </form>
    </aside>
  </div>
</section>
@endsection
