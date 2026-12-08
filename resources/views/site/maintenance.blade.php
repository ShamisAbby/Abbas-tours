@php $company = \App\Services\Settings::companyName(); @endphp<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Wartungsarbeiten – {{ $company }}</title>
<link rel="stylesheet" href="{!! vasset('css/site.css') !!}">
</head>
<body class="maintenance-page">
  <main class="maintenance">
    <div class="maintenance-card">
      <span class="brand-mark">{!! icon('sun') !!}</span>
      <p class="eyebrow">{{ $company }}</p>
      <h1 class="h-display">Wir sind gleich zurück</h1>
      <p>{{ $message ?: 'Wir arbeiten gerade an unserer Website.' }}</p>
      @if ($m = \App\Services\Settings::get('company_email'))<p>E-Mail: <a href="mailto:{{ $m }}">{{ $m }}</a></p>@endif
      @if ($wa = whatsapp_link('Hallo!'))<a class="btn btn-primary" href="{{ $wa }}">WhatsApp</a>@endif
    </div>
  </main>
</body>
</html>
