@extends('site.layout')

@section('content')
@php use App\Services\Settings; @endphp
@php
$map = trim((string) Settings::get('google_maps_embed', ''));
// Accept either a full <iframe> embed code or the plain embed URL; only Google Maps URLs are used.
if ($map !== '' && preg_match('#src="([^"]+)"#', $map, $m)) {
    $map = $m[1];
}
$map = preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed#', $map) ? $map : '';
@endphp
@include('site.partials.page_hero', ['title' => 'Kontakt', 'eyebrow' => 'Wir sind für Sie da', 'intro' => 'Fragen zu einer Tour, eine individuelle Safari oder ein besonderer Wunsch? Schreiben Sie uns – wir antworten persönlich.'])
<section class="section section-tight">
  <div class="container contact-layout">
    <form class="card form-card" method="post" action="{{ route('contact.store') }}">
      @csrf{!! form_guard() !!}
      <input type="hidden" name="_sk" value="{{ random_token(16) }}">
      <h2 class="sub-title">Nachricht senden</h2>
      <div class="form-grid">
        <label class="field"><span>Name *</span><input name="name" required maxlength="150" autocomplete="name" value="{{ old('name') }}" class="{!! error_for('name') ? 'is-invalid' : '' !!}"><small class="field-error">{{ error_for('name') }}</small></label>
        <label class="field"><span>E-Mail *</span><input type="email" name="email" required autocomplete="email" value="{{ old('email') }}" class="{!! error_for('email') ? 'is-invalid' : '' !!}"><small class="field-error">{{ error_for('email') }}</small></label>
        <label class="field"><span>Telefon</span><input type="tel" name="phone" autocomplete="tel" value="{{ old('phone') }}"><small class="field-error">{{ error_for('phone') }}</small></label>
        <label class="field"><span>Betreff</span><input name="subject" maxlength="200" value="{{ old('subject') }}"></label>
        <label class="field field-full"><span>Nachricht *</span><textarea name="message" rows="6" required minlength="10" maxlength="5000" class="{!! error_for('message') ? 'is-invalid' : '' !!}">{{ old('message') }}</textarea><small class="field-error">{{ error_for('message') }}</small></label>
        <label class="check field-full"><input type="checkbox" name="consent" value="1" required> <span>Ich stimme zu, dass meine Angaben zur Beantwortung meiner Anfrage verarbeitet werden (<a href="{!! url('datenschutz') !!}">Datenschutz</a>). *</span></label>
        <small class="field-error field-full">{{ error_for('consent') }}</small>
      </div>
      <button class="btn btn-primary" x-data="{ s: false }" @click="setTimeout(() => s = true)" :disabled="s">Nachricht senden</button>
    </form>
    <aside class="contact-aside">
      <div class="card">
        <h2 class="sub-title">Direkter Kontakt</h2>
        <ul class="contact-list">
          @if ($p = Settings::get('company_phone'))<li>{!! icon('phone') !!}<div><small>Telefon</small><a href="tel:{{ preg_replace('/[^+\d]/', '', $p) }}">{{ $p }}</a></div></li>@endif
          @if ($wa = whatsapp_link('Hallo, ich habe eine Frage.'))<li>{!! icon('whatsapp') !!}<div><small>WhatsApp</small><a href="{{ $wa }}" target="_blank" rel="noopener">Nachricht schreiben</a></div></li>@endif
          @if ($m = Settings::get('company_email'))<li>{!! icon('mail') !!}<div><small>E-Mail</small><a href="mailto:{{ $m }}">{{ $m }}</a></div></li>@endif
          @if ($a = Settings::get('company_address'))<li>{!! icon('pin') !!}<div><small>Adresse</small><span>{!! nl2br(e($a)) !!}</span></div></li>@endif
        </ul>
        @php
$socials = array_filter(['facebook' => Settings::get('social_facebook'), 'instagram' => Settings::get('social_instagram'), 'tiktok' => Settings::get('social_tiktok'), 'youtube' => Settings::get('social_youtube'), 'tripadvisor' => Settings::get('social_tripadvisor')]);
@endphp
        @if ($socials)<div class="socials is-dark">@foreach ($socials as $net => $link)<a href="{{ $link }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($net) }}">{!! icon($net) !!}</a>@endforeach</div>@endif
      </div>
      @if ($map)
      <div class="map-embed" x-data="{ load: false }">
        <template x-if="load"><iframe :src="'{{ $map }}'" title="Karte" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></template>
        <div class="map-consent" x-show="!load">{!! icon('map', 'icon icon-lg') !!}<p>Beim Laden der Karte werden Daten an Google übertragen.</p><button type="button" class="btn btn-outline btn-sm" @click="load = true">Karte laden</button></div>
      </div>
      @endif
    </aside>
  </div>
</section>
@endsection
