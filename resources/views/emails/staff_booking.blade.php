@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
{!! MailUi::h1('New booking request') !!}
<p>A new booking request was submitted on the website. It is <strong>not confirmed</strong> until you approve it in the dashboard.</p>
{!! MailUi::table(array_merge(MailUi::bookingRows($b, false), ['Customer' => $b['customer_name'], 'Email' => $b['email'], 'Phone' => $b['phone'], 'Country' => $b['country'], 'Requirements' => $b['requirements'], 'Special requests' => $b['special_requests']])) !!}
{!! MailUi::button($adminUrl, 'Review booking') !!}
@endsection
