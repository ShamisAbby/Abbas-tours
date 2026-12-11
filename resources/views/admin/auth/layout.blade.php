@php $company = \App\Services\Settings::companyName(); @endphp<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>@hasSection('title')@yield('title')@else{{ $title ?? 'Sign in' }}@endif · {{ $company }}</title>
<link rel="icon" href="{!! vasset('img/favicon.svg') !!}">
<link rel="stylesheet" href="{!! vasset('css/cselect.css') !!}">
<link rel="stylesheet" href="{!! vasset('css/admin.css') !!}">
</head>
<body>
<div class="auth">
  <div class="auth-art"><p>{{ $company }}<br>Admin</p></div>
  <div class="auth-form">
    <div class="auth-box">
      <span class="sb-mark">{!! icon('sun') !!}</span>
      @if ($m = session('success'))<div class="alert is-success">{!! icon('check') !!}<span>{{ $m }}</span></div>@endif
      @if ($m = session('error'))<div class="alert is-error">{!! icon('alert') !!}<span>{{ $m }}</span></div>@endif
      @yield('content')
    </div>
  </div>
</div>
<script src="{!! vasset('js/pwtoggle.js') !!}" defer></script>
</body>
</html>
