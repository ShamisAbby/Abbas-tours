@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
{!! MailUi::h1($heading) !!}
<p>{!! nl2br(e($body)) !!}</p>
@endsection
