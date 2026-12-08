@extends('emails.layout')
@php use App\Support\MailUi; use App\Services\Settings; @endphp

@section('content')
{!! MailUi::h1('Reset your password') !!}
<p>Hello {{ $admin['name'] }},</p>
<p>We received a request to reset the password for your admin account. Click the button below to choose a new password. The link is valid for 60 minutes and can be used once.</p>
{!! MailUi::button($resetUrl, 'Choose a new password') !!}
<p style="color:#6f6660;font-size:13px;">If you did not request this, you can ignore this email – your password will not change.</p>
@endsection
