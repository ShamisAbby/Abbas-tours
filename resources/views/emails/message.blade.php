@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
<p>Guten Tag {{ $greetingName }},</p>
<div style="margin:0 0 18px;">{!! nl2br(e($body)) !!}</div>
@if ($reference)<p style="color:#6f6660;font-size:13px;">Buchungsnummer: {{ $reference }}</p>@endif
@if (!empty($trackingUrl)){!! MailUi::button($trackingUrl, 'Buchungsstatus ansehen') !!}@endif
<p>Herzliche Grüße<br>{{ Settings::companyName() }}</p>
@endsection
