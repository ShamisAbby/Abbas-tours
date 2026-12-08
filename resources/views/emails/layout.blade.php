@php
use App\Services\Settings;

$company = Settings::companyName();
$logo = Settings::get('company_logo');
$de = ($lang ?? 'de') === 'de';
@endphp<!DOCTYPE html>
<html lang="{!! $de ? 'de' : 'en' !!}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="x-apple-disable-message-reformatting">
<title>{{ $company }}</title>
<style>
  body { margin: 0; padding: 0; background: #f6efe9; }
  a { color: #ba6827; }
  @media (max-width: 620px) { .wrap { width: 100% !important; } .pad { padding: 24px 20px !important; } .kv td { display: block; width: 100% !important; padding: 2px 0 !important; } }
</style>
</head>
<body style="margin:0;padding:0;background:#f6efe9;font-family:Arial,Helvetica,sans-serif;color:#252525;">
<span style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader ?? '' }}</span>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6efe9;">
  <tr><td align="center" style="padding:28px 12px;">
    <table role="presentation" class="wrap" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;">
      <tr><td style="background:#ba6827;padding:26px 36px;" class="pad">
        @if ($logo)<img src="{{ media_url($logo) }}" alt="{{ $company }}" height="44" style="display:block;height:44px;width:auto;background:#fff;border-radius:6px;padding:4px 8px;">@else
        <span style="font-size:20px;font-weight:bold;color:#ffffff;letter-spacing:.5px;text-transform:uppercase;">{{ $company }}</span>@endif
      </td></tr>
      <tr><td class="pad" style="padding:36px 36px 28px;font-size:15px;line-height:1.6;color:#252525;">
        @yield('content')
      </td></tr>
      <tr><td style="background:#fff0e6;padding:22px 36px;font-size:12.5px;line-height:1.6;color:#6f6660;" class="pad">
        <strong style="color:#252525;">{{ $company }}</strong><br>
        @if ($a = Settings::get('company_address')){!! nl2br(e($a)) !!}<br>@endif
        @if ($p = Settings::get('company_phone')){!! $de ? 'Tel.' : 'Phone' !!} {{ $p }} · @endif
        @if ($m = Settings::get('company_email'))<a href="mailto:{{ $m }}" style="color:#ba6827;">{{ $m }}</a> · @endif
        <a href="{{ url('/') }}" style="color:#ba6827;">{{ parse_url((string) config('app.url'), PHP_URL_HOST) }}</a>
        @if ($de)<br><a href="{{ url('impressum') }}" style="color:#6f6660;">Impressum</a> · <a href="{{ url('datenschutz') }}" style="color:#6f6660;">Datenschutz</a>@endif
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
