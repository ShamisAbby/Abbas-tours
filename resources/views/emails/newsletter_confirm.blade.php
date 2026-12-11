@extends('emails.layout')
@php use App\Support\MailUi; @endphp

@section('content')
{!! MailUi::h1('Bitte bestätigen Sie Ihre Anmeldung') !!}
<p>Guten Tag,</p>
<p>vielen Dank für Ihr Interesse an unserem Newsletter. Damit wir Ihnen Neuigkeiten und Reisetipps zu Sansibar und Tansania senden dürfen, bestätigen Sie bitte Ihre E-Mail-Adresse mit einem Klick:</p>
{!! MailUi::button($confirmUrl, 'Anmeldung bestätigen') !!}
<p style="color:#6f6660;font-size:13px;">Wenn Sie sich nicht angemeldet haben, ignorieren Sie diese E-Mail einfach – Sie erhalten dann keine weiteren Nachrichten von uns.</p>
@endsection
