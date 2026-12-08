@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
{!! MailUi::h1($isQuote ? 'Ihre Angebotsanfrage ist eingegangen' : 'Vielen Dank für Ihre Nachricht') !!}
<p>Guten Tag {{ $i['name'] }},</p>
<p>{!! $isQuote ? 'vielen Dank für Ihre Angebotsanfrage. Wir stellen Ihnen ein persönliches Angebot zusammen und melden uns so bald wie möglich bei Ihnen.' : 'vielen Dank für Ihre Nachricht. Wir haben sie erhalten und melden uns so bald wie möglich bei Ihnen.' !!}</p>
{!! MailUi::table($isQuote ? ['Tour / Reiseziel' => $i['tour_interest'], 'Reisedatum' => $i['travel_date'] ? de_date($i['travel_date']) : 'Noch offen', 'Personen' => (string) $i['people'], 'Ihre Nachricht' => $i['message']] : ['Betreff' => $i['subject'], 'Ihre Nachricht' => $i['message']]) !!}
<p style="color:#6f6660;font-size:13px;">Dies ist eine automatische Eingangsbestätigung{!! $isQuote ? ' – noch kein verbindliches Angebot' : '' !!}.</p>
<p>Herzliche Grüße<br>{{ Settings::companyName() }}</p>
@endsection
