@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
@if ($kind === 'rejected')
{!! MailUi::h1('Information zu Ihrer Buchungsanfrage') !!}
<p>Guten Tag {{ $b['customer_name'] }},</p>
<p>vielen Dank für Ihr Interesse. Leider können wir Ihre Anfrage <strong>{{ $b['reference'] }}</strong> für „{{ $b['tour_title'] }}“ am {{ de_date($b['travel_date']) }} nicht bestätigen.</p>
@else
{!! MailUi::h1('Ihre Buchung wurde storniert') !!}
<p>Guten Tag {{ $b['customer_name'] }},</p>
<p>hiermit bestätigen wir die Stornierung Ihrer Buchung <strong>{{ $b['reference'] }}</strong> für „{{ $b['tour_title'] }}“ am {{ de_date($b['travel_date']) }}.</p>
@endif
@if (trim((string) $reason) !== ''){!! MailUi::note(nl2br(e($reason))) !!}@endif
<p>Gern helfen wir Ihnen, eine Alternative zu finden – antworten Sie einfach auf diese E-Mail.</p>
<p>Herzliche Grüße<br>{{ Settings::companyName() }}</p>
@endsection
