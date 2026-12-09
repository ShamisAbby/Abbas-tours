@extends('site.layout')

@section('scripts')
<script src="{!! vasset('js/booking.js') !!}"></script>
@endsection

@section('content')
@php
$errs = $errors->getMessages();
$startStep = $errs ? (array_intersect(array_keys($errs), ['name', 'email', 'phone', 'country', 'special_requests']) ? 2 : (isset($errs['consent']) ? 3 : 1)) : 1;
$countries = ['Deutschland', 'Österreich', 'Schweiz', 'Liechtenstein', 'Luxemburg', 'Belgien', 'Niederlande', 'Italien', 'Frankreich', 'Spanien', 'Vereinigtes Königreich', 'Vereinigte Staaten', 'Tansania', 'Kenia', 'Anderes Land'];
@endphp
@include('site.partials.page_hero', ['title' => 'Buchungsanfrage', 'eyebrow' => 'In 3 Schritten', 'intro' => 'Unverbindlich und kostenlos: Wir prüfen die Verfügbarkeit und bestätigen Ihre Buchung persönlich.'])

<section class="section section-tight">
  <div class="container booking-wrap">
    @if (!$tour)
    <form class="card booking-pick" method="get" action="{!! url('buchen') !!}">
      <h2 class="block-title">Welches Erlebnis möchten Sie anfragen?</h2>
      @if ($tours->isNotEmpty())
      <label class="field"><span>Tour oder Safari</span>
        <span class="select"><select name="tour" required onchange="this.form.submit()"><option value="">Bitte wählen …</option>
          <optgroup label="Ausflüge">@foreach ($tours->where('tour_type', '!=', 'safari') as $t)<option value="{{ $t['slug'] }}">{{ $t['title'] }}</option>@endforeach</optgroup>
          <optgroup label="Safaris">@foreach ($tours->where('tour_type', 'safari') as $t)<option value="{{ $t['slug'] }}">{{ $t['title'] }}</option>@endforeach</optgroup>
        </select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      </label>
      <button class="btn btn-primary">Weiter</button>
      @else
      <p>Derzeit sind keine Touren online buchbar. Senden Sie uns einfach Ihre Wünsche – wir erstellen ein persönliches Angebot.</p>
      @endif
      <p class="muted">Sie haben noch keine genaue Vorstellung? <button type="button" class="link-btn" @click="openQuote()">Fordern Sie ein individuelles Angebot an.</button></p>
    </form>
    @else
    <form class="booking" method="post" action="{{ route('booking.store') }}" novalidate
          x-data="booking({{ json_encode($pricing) }}, {!! $startStep !!}, {{ json_encode(['participants' => (int) old('participants', max(2, (int) $tour['min_participants'])), 'options' => array_map('intval', (array) old('options', []))]) }})"
          :data-dir="dir" @submit="submitting = true">
      @csrf{!! form_guard() !!}
      <input type="hidden" name="_sk" value="{{ $submissionKey }}">
      <input type="hidden" name="tour_slug" value="{{ $tour['slug'] }}">

      <ol class="wizard-steps" aria-label="Fortschritt">
        @foreach ([1 => 'Erlebnis', 2 => 'Ihre Daten', 3 => 'Prüfen & senden'] as $n => $label)
        <li :class="{ 'is-active': step === {!! $n !!}, 'is-done': step > {!! $n !!} }"><span class="wizard-num">{!! $n !!}</span><span>{!! $label !!}</span></li>
        @endforeach
      </ol>

      <div class="booking-grid">
        <div class="card booking-main">
          <!-- STEP 1 -->
          <fieldset x-show="step === 1" x-ref="step1" class="slide-in" x-transition:enter="slide-in" x-transition:enter-start="slide-from" x-transition:enter-end="slide-to">
            <legend class="block-title">Erlebnis auswählen</legend>
            <div class="selected-tour">
              {!! picture($tour['image'], $tour['title'], 'thumb') !!}
              <div><strong>{{ $tour['title'] }}</strong><small>{{ $tour['duration'] }}</small><a href="{!! url('buchen') !!}">Anderes Erlebnis wählen</a></div>
            </div>
            <div class="form-grid">
              <label class="field"><span>Reisedatum *</span><input type="date" name="travel_date" required :min="today" value="{{ old('travel_date') }}" class="{!! error_for('travel_date') ? 'is-invalid' : '' !!}"><small class="field-error">{{ error_for('travel_date') }}</small></label>
              <div class="field"><span>Teilnehmer *</span>
                <div class="stepper">
                  <button type="button" @click="setPeople(people - 1)" :disabled="people <= cfg.min" aria-label="Weniger">−</button>
                  <input type="number" name="participants" x-model.number="people" @change="setPeople(people)" :min="cfg.min" :max="cfg.max" required aria-label="Anzahl Teilnehmer">
                  <button type="button" @click="setPeople(people + 1)" :disabled="people >= cfg.max" aria-label="Mehr">+</button>
                </div>
                <small class="field-hint">Möglich: <span x-text="cfg.min"></span>–<span x-text="cfg.max"></span> Personen</small>
                <small class="field-error">{{ error_for('participants') }}</small>
              </div>
            </div>
            <template x-if="cfg.options.length">
              <div class="field">
                <span>Zusatzoptionen</span>
                <div class="option-picks">
                  <template x-for="o in cfg.options" :key="o.id">
                    <label class="option-pick" :class="{ 'is-checked': selected.includes(o.id) }">
                      <input type="checkbox" name="options[]" :value="o.id" x-model.number="selected">
                      <span class="option-pick-body"><strong x-text="o.name"></strong><small x-text="o.description"></small></span>
                      <span class="option-pick-price" x-text="o.price > 0 ? '+ ' + eur(o.price) + (o.type === 'per_person' ? ' p. P.' : ' / Buchung') : 'inklusive'"></span>
                    </label>
                  </template>
                </div>
              </div>
            </template>
            <label class="field"><span>Besondere Anforderungen</span><textarea name="requirements" rows="3" maxlength="2000" placeholder="z. B. Abholung vom Hotel, Kindersitz, vegetarisches Essen, Mobilität …">{{ old('requirements') }}</textarea></label>
            <div class="wizard-actions"><span></span><button type="button" class="btn btn-primary" @click="next(1)">Weiter zu Ihren Daten {!! icon('arrow-right', 'icon icon-sm') !!}</button></div>
          </fieldset>

          <!-- STEP 2 -->
          <fieldset x-show="step === 2" x-cloak x-ref="step2" class="slide-in" x-transition:enter="slide-in" x-transition:enter-start="slide-from" x-transition:enter-end="slide-to">
            <legend class="block-title">Ihre Kontaktdaten</legend>
            <div class="form-grid">
              <label class="field field-full"><span>Vollständiger Name *</span><input name="name" required minlength="2" maxlength="150" autocomplete="name" value="{{ old('name') }}" class="{!! error_for('name') ? 'is-invalid' : '' !!}"><small class="field-error">{{ error_for('name') }}</small></label>
              <label class="field"><span>E-Mail-Adresse *</span><input type="email" name="email" required autocomplete="email" value="{{ old('email') }}" class="{!! error_for('email') ? 'is-invalid' : '' !!}"><small class="field-error">{{ error_for('email') }}</small></label>
              <label class="field"><span>Telefon (mit Ländervorwahl) *</span><input type="tel" name="phone" required pattern="^\+?[0-9 ()\/.\-]{6,25}$" autocomplete="tel" placeholder="+49 …" value="{{ old('phone') }}" class="{!! error_for('phone') ? 'is-invalid' : '' !!}"><small class="field-error">{{ error_for('phone') }}</small></label>
              <label class="field field-full"><span>Land *</span>
                <span class="select"><select name="country" required class="{!! error_for('country') ? 'is-invalid' : '' !!}"><option value="">Bitte wählen</option>@foreach ($countries as $c)<option{!! old('country') === $c ? ' selected' : '' !!}>{{ $c }}</option>@endforeach</select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
                <small class="field-error">{{ error_for('country') }}</small>
              </label>
              <label class="field field-full"><span>Besondere Wünsche</span><textarea name="special_requests" rows="3" maxlength="3000" placeholder="Name Ihres Hotels, Anreise, Fragen …">{{ old('special_requests') }}</textarea></label>
            </div>
            <div class="wizard-actions"><button type="button" class="btn btn-outline" @click="step = 1">{!! icon('chevron-left', 'icon icon-sm') !!} Zurück</button><button type="button" class="btn btn-primary" @click="next(2)">Weiter zur Übersicht {!! icon('arrow-right', 'icon icon-sm') !!}</button></div>
          </fieldset>

          <!-- STEP 3 -->
          <fieldset x-show="step === 3" x-cloak class="slide-in" x-transition:enter="slide-in" x-transition:enter-start="slide-from" x-transition:enter-end="slide-to">
            <legend class="block-title">Prüfen & absenden</legend>
            <dl class="review-list">
              <div><dt>Erlebnis</dt><dd>{{ $tour['title'] }}</dd></div>
              <div><dt>Reisedatum</dt><dd x-text="step === 3 ? fmtDate(field('travel_date')) : ''"></dd></div>
              <div><dt>Teilnehmer</dt><dd x-text="people + (people === 1 ? ' Person' : ' Personen')"></dd></div>
              <div><dt>Optionen</dt><dd x-text="selectedOptions().map(o => o.name).join(', ') || 'Keine'"></dd></div>
              <div><dt>Name</dt><dd x-text="step === 3 ? field('name') : ''"></dd></div>
              <div><dt>E-Mail</dt><dd x-text="step === 3 ? field('email') : ''"></dd></div>
              <div><dt>Telefon</dt><dd x-text="step === 3 ? field('phone') : ''"></dd></div>
              <div><dt>Land</dt><dd x-text="step === 3 ? field('country') : ''"></dd></div>
            </dl>
            <label class="check"><input type="checkbox" name="consent" value="1" required {!! old('consent') ? 'checked' : '' !!}> <span>Ich habe die <a href="{!! url('agb') !!}" target="_blank">AGB</a> und die <a href="{!! url('datenschutz') !!}" target="_blank">Datenschutzerklärung</a> gelesen und bin mit der Verarbeitung meiner Daten zur Bearbeitung der Anfrage einverstanden. *</span></label>
            <small class="field-error">{{ error_for('consent') }}</small>
            <p class="notice">{!! icon('info', 'icon icon-sm') !!} Dies ist eine <strong>Buchungsanfrage</strong>. Ihre Buchung ist erst verbindlich, wenn wir sie nach Prüfung der Verfügbarkeit per E-Mail bestätigen.</p>
            <div class="wizard-actions"><button type="button" class="btn btn-outline" @click="step = 2">{!! icon('chevron-left', 'icon icon-sm') !!} Zurück</button><button type="submit" class="btn btn-primary" :disabled="submitting"><span x-show="!submitting">Buchungsanfrage senden</span><span x-show="submitting">Wird gesendet …</span></button></div>
          </fieldset>
        </div>

        <aside class="card booking-summary" aria-live="polite">
          <p class="eyebrow">Ihre Auswahl</p>
          <h2 class="summary-title">{{ $tour['title'] }}</h2>
          <dl class="summary-lines">
            <template x-if="!quote.onRequest && quote.perPerson !== null"><div><dt x-text="'Grundpreis (' + people + ' × ' + eur(quote.perPerson) + ')'"></dt><dd x-text="eur(quote.base)"></dd></div></template>
            <template x-for="o in quote.options" :key="o.id"><div><dt x-text="o.name"></dt><dd x-text="eur(o.total)"></dd></div></template>
          </dl>
          <div class="summary-total">
            <span>Geschätzter Gesamtpreis</span>
            <strong x-text="quote.total !== null ? eur(shownTotal) : 'Preis auf Anfrage'"></strong>
          </div>
          <p class="muted small" x-show="quote.tierLabel" x-text="quote.tierLabel"></p>
          <p class="muted small" x-show="quote.onRequest">Wir senden Ihnen den genauen Preis mit unserer Bestätigung.</p>
          <p class="muted small">Unverbindliche Schätzung. Der endgültige Preis wird mit der Bestätigung mitgeteilt.</p>
        </aside>
      </div>
    </form>
    @endif
  </div>
</section>
@endsection
