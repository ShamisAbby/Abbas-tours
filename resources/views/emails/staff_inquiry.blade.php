@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
{!! MailUi::h1($isQuote ? 'New quote request' : 'New contact message') !!}
{!! MailUi::table(['Name' => $i['name'], 'Email' => $i['email'], 'Phone' => $i['phone'], 'Subject' => $i['subject'], 'Tour / destination' => $i['tour_interest'], 'Travel date' => $i['travel_date'] ? en_date($i['travel_date']) : null, 'People' => $i['people'] ? (string) $i['people'] : null, 'Message' => $i['message'], 'Page' => $i['source_url']]) !!}
{!! MailUi::button($adminUrl, 'Open in dashboard') !!}
@endsection
