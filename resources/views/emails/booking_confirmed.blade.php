@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
{!! MailUi::h1('Ihre Buchung ist bestätigt') !!}
<p>Guten Tag {{ $b['customer_name'] }},</p>
<p>wir freuen uns, Ihnen Ihre Buchung verbindlich zu bestätigen. Die Buchungsbestätigung finden Sie <strong>als PDF im Anhang</strong> dieser E-Mail.</p>
@php $rows = MailUi::bookingRows($b);
unset($rows['Geschätzter Preis']); @endphp
{!! MailUi::table(array_merge($rows, ['Gesamtpreis' => $b['estimated_total'] !== null ? money($b['estimated_total']) : 'Wird separat mitgeteilt'])) !!}
{!! MailUi::button($trackingUrl, 'Buchung online ansehen') !!}
<p>Zahlungs- und Stornierungsbedingungen entnehmen Sie bitte unseren <a href="{{ url('agb') }}">AGB</a>. Bei Fragen antworten Sie einfach auf diese E-Mail.</p>
<p>Wir freuen uns auf Sie!<br>{{ Settings::companyName() }}</p>
@endsection
