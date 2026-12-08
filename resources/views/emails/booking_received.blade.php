@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
{!! MailUi::h1('Ihre Buchungsanfrage ist eingegangen') !!}
<p>Guten Tag {{ $b['customer_name'] }},</p>
<p>vielen Dank für Ihre Anfrage! Wir haben sie erhalten und prüfen nun die Verfügbarkeit.</p>
{!! MailUi::note('<strong>Bitte beachten Sie:</strong> Ihre Buchung ist noch <strong>nicht bestätigt</strong>. Sie erhalten eine verbindliche Buchungsbestätigung mit PDF, sobald wir Ihre Anfrage geprüft haben.') !!}
{!! MailUi::table(MailUi::bookingRows($b)) !!}
<p>Den aktuellen Status Ihrer Anfrage können Sie jederzeit hier abrufen:</p>
{!! MailUi::button($trackingUrl, 'Buchungsstatus ansehen') !!}
<p>Haben Sie Fragen? Antworten Sie einfach auf diese E-Mail.</p>
<p>Herzliche Grüße<br>{{ Settings::companyName() }}</p>
@endsection
