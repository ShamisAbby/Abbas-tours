@extends('site.layout')

@section('content')
<section class="section">
  <div class="container narrow">
    <div class="card result-card">
      <span class="done-icon">{!! icon('check') !!}</span>
      <p class="eyebrow">Anfrage eingegangen</p>
      <h1 class="page-title is-dark">Vielen Dank, {{ explode(' ', $b['customer_name'])[0] }}!</h1>
      <p class="lead">Ihre Buchungsanfrage ist bei uns eingegangen. Wir prüfen die Verfügbarkeit und melden uns schnellstmöglich bei Ihnen. <strong>Ihre Buchung ist noch nicht bestätigt</strong> – Sie erhalten die verbindliche Bestätigung mit PDF per E-Mail.</p>
      <dl class="review-list">
        <div><dt>Buchungsnummer</dt><dd><strong>{{ $b['reference'] }}</strong></dd></div>
        <div><dt>Erlebnis</dt><dd>{{ $b['tour_title'] }}</dd></div>
        <div><dt>Reisedatum</dt><dd>{{ de_date($b['travel_date']) }}</dd></div>
        <div><dt>Teilnehmer</dt><dd>{!! (int) $b['participants'] !!}</dd></div>
        <div><dt>Geschätzter Preis</dt><dd>{!! $b['estimated_total'] !== null ? e(money($b['estimated_total'])) : 'Preis auf Anfrage' !!}</dd></div>
        <div><dt>Status</dt><dd><span class="status status-received">Eingegangen</span></dd></div>
      </dl>
      <p>Eine Eingangsbestätigung wurde an <strong>{{ $b['email'] }}</strong> gesendet. Den aktuellen Status können Sie jederzeit über diesen persönlichen Link abrufen:</p>
      <div class="result-actions">
        <a class="btn btn-primary" href="{{ $trackingUrl }}">Buchungsstatus ansehen</a>
        <a class="btn btn-outline" href="{!! url('/') !!}">Zur Startseite</a>
      </div>
    </div>
  </div>
</section>
@endsection
