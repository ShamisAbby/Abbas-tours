@extends('site.layout')

@section('content')
@php
seo()->set(['title' => $status === 404 ? 'Seite nicht gefunden' : 'Fehler', 'noindex' => true]);
$titles = [404 => 'Seite nicht gefunden', 403 => 'Kein Zugriff', 419 => 'Sitzung abgelaufen', 422 => 'Anfrage nicht möglich', 429 => 'Zu viele Anfragen', 500 => 'Etwas ist schiefgelaufen', 503 => 'Vorübergehend nicht verfügbar'];
$texts = [404 => 'Die gesuchte Seite existiert nicht (mehr). Vielleicht finden Sie Ihr nächstes Erlebnis hier:', 500 => 'Ein unerwarteter Fehler ist aufgetreten. Bitte versuchen Sie es in wenigen Minuten erneut.'];
@endphp
<section class="section error-page">
  <div class="container narrow is-center-text">
    <p class="error-code">{!! (int) $status !!}</p>
    <h1 class="page-title is-dark">{{ $titles[$status] ?? 'Fehler' }}</h1>
    <p class="lead">{{ $texts[$status] ?? ($message && $status !== 500 ? $message : 'Bitte versuchen Sie es erneut.') }}</p>
    <div class="result-actions is-center">
      <a class="btn btn-primary" href="{!! url('/') !!}">Zur Startseite</a>
      <a class="btn btn-outline" href="{!! url('ausfluege') !!}">Ausflüge</a>
      <a class="btn btn-outline" href="{!! url('safaris') !!}">Safaris</a>
    </div>
  </div>
</section>
@endsection
