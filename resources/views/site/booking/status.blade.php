@extends('site.layout')

@section('content')
@php use App\Models\Booking as Bookings; @endphp
@php
$order = ['received', 'under_review', 'confirmed', 'completed'];
$isNegative = in_array($b['status'], ['rejected', 'cancelled'], true);
$reached = $isNegative ? -1 : array_search($b['status'], $order, true);
$explain = [
    'received' => 'Wir haben Ihre Anfrage erhalten und prüfen sie in Kürze.',
    'under_review' => 'Wir prüfen gerade Verfügbarkeit und Details. Sie hören bald von uns.',
    'confirmed' => 'Ihre Buchung ist bestätigt. Die Bestätigung mit allen Details haben wir Ihnen als PDF per E-Mail gesendet.',
    'rejected' => 'Leider können wir diese Anfrage nicht bestätigen. Bitte prüfen Sie Ihre E-Mails – gern schlagen wir eine Alternative vor.',
    'cancelled' => 'Diese Buchung wurde storniert. Bei Fragen kontaktieren Sie uns bitte.',
    'completed' => 'Diese Reise ist abgeschlossen. Wir hoffen, Sie hatten eine wunderbare Zeit!',
];
@endphp
@include('site.partials.page_hero', ['title' => 'Buchung ' . $b['reference'], 'eyebrow' => 'Buchungsstatus'])
<section class="section section-tight">
  <div class="container narrow">
    <div class="card">
      <div class="status-head">
        <span class="status status-{{ $b['status'] }}">{{ Bookings::label($b['status']) }}</span>
        <p>{{ $explain[$b['status']] ?? '' }}</p>
      </div>
      @if (!$isNegative)
      <ol class="status-track">
        @foreach ($order as $i => $st)
        <li class="{!! $i <= $reached ? 'is-done' : '' !!}{!! $i === $reached ? ' is-current' : '' !!}"><span class="track-dot">{!! $i <= $reached ? icon('check', 'icon icon-xs') : '' !!}</span><span>{{ Bookings::label($st) }}</span></li>
        @endforeach
      </ol>
      @endif
      <dl class="review-list">
        <div><dt>Erlebnis</dt><dd>{{ $b['tour_title'] }}</dd></div>
        <div><dt>Reisedatum</dt><dd>{{ de_date($b['travel_date']) }}</dd></div>
        <div><dt>Teilnehmer</dt><dd>{!! (int) $b['participants'] !!}</dd></div>
        <div><dt>{!! $b['status'] === 'confirmed' || $b['status'] === 'completed' ? 'Preis' : 'Geschätzter Preis' !!}</dt><dd>{!! $b['estimated_total'] !== null ? e(money($b['estimated_total'])) : 'Preis auf Anfrage' !!}</dd></div>
        <div><dt>Angefragt am</dt><dd>{{ de_date($b['created_at'], true) }}</dd></div>
      </dl>
      @if ($history->isNotEmpty())
      <h2 class="sub-title">Verlauf</h2>
      <ul class="history">
        @foreach ($history->reverse() as $h)<li><span>{{ Bookings::label($h['to_status']) }}</span><time>{{ de_date($h['created_at'], true) }}</time></li>@endforeach
      </ul>
      @endif
      <p class="muted small">Fragen zu Ihrer Buchung? Antworten Sie einfach auf unsere E-Mail{!! whatsapp_link() ? ' oder schreiben Sie uns per <a href="' . e(whatsapp_link('Frage zu meiner Buchung ' . $b['reference'])) . '" target="_blank" rel="noopener">WhatsApp</a>' : '' !!}.</p>
    </div>
  </div>
</section>
@endsection
