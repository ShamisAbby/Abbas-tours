@php
use App\Services\Settings;


$company = Settings::companyName();
$pageType = $pageType ?? 'other';
$isHome = $pageType === 'home';
$noindex = seo()->get('noindex') || ! app()->isProduction();
@endphp<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ seo()->title() }}</title>
<meta name="description" content="{{ seo()->description() }}">
<link rel="canonical" href="{{ seo()->canonical() }}">
@if ($noindex)<meta name="robots" content="noindex, follow">@endif
<meta property="og:locale" content="de_DE">
<meta property="og:site_name" content="{{ $company }}">
<meta property="og:type" content="{{ seo()->get('type', 'website') }}">
<meta property="og:title" content="{{ seo()->get('title', $company) }}">
<meta property="og:description" content="{{ seo()->description() }}">
<meta property="og:url" content="{{ seo()->canonical() }}">
<meta property="og:image" content="{{ seo()->image() }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ seo()->get('title', $company) }}">
<meta name="twitter:description" content="{{ seo()->description() }}">
<meta name="twitter:image" content="{{ seo()->image() }}">
@if ($v = Settings::get('google_site_verification'))<meta name="google-site-verification" content="{{ $v }}">@endif
<meta name="theme-color" content="#ba6827">
<link rel="icon" href="{{ Settings::get('favicon') ? media_url(Settings::get('favicon')) : vasset('img/favicon.svg') }}">
<link rel="preload" href="{!! url('assets/fonts/bebas-neue-latin.woff2') !!}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{!! url('assets/fonts/urbanist-latin.woff2') !!}" as="font" type="font/woff2" crossorigin>
@if (is_file(public_path('assets/fonts/sherborne-medium-display.woff2')))
<link rel="preload" href="{!! url('assets/fonts/sherborne-medium-display.woff2') !!}" as="font" type="font/woff2" crossorigin>
<style>@font-face { font-family: "Sherborne Medium Display"; src: url("{!! url('assets/fonts/sherborne-medium-display.woff2') !!}") format("woff2"); font-weight: 100 900; font-style: normal; font-display: swap; }</style>
@endif
<link rel="stylesheet" href="{!! vasset('css/cselect.css') !!}">
<link rel="stylesheet" href="{!! vasset('css/site.css') !!}">
{!! seo()->jsonLd() !!}
@yield('head')
</head>
<body class="{!! $isHome ? 'is-home' : 'is-inner' !!}" data-pt="{{ $pageType }}" data-id="{{ (string) ($pageId ?? '') }}" x-data="site()" @keydown.escape.window="closeAll()">
<a class="skip-link" href="#main">Zum Inhalt springen</a>
@include('site.partials.header')
<main id="main">
@if ($msg = session('success'))<div class="container"><div class="alert alert-success" role="status">{!! icon('check') !!}<span>{{ $msg }}</span></div></div>@endif
@if ($msg = session('error'))<div class="container"><div class="alert alert-error" role="alert">{!! icon('alert') !!}<span>{{ $msg }}</span></div></div>@endif
@yield('content')
</main>
@include('site.partials.footer')
@include('site.partials.quote_modal')
@php $whatsappMessage = html_entity_decode(trim($__env->yieldContent('whatsappMessage')), ENT_QUOTES) ?: null; @endphp
@if ($wa = whatsapp_link($whatsappMessage ?? ('Hallo, ich interessiere mich für Ihre Touren. (' . seo()->canonical() . ')')))
<a class="wa-float" href="{{ $wa }}" target="_blank" rel="noopener" aria-label="Per WhatsApp schreiben">{!! icon('whatsapp') !!}<span>WhatsApp</span></a>
@endif
<button class="to-top" type="button" x-show="scrolled" x-transition.opacity @click="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Nach oben">{!! icon('arrow-up') !!}</button>
<script>window.APP_BASE = {!! json_encode(rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/')) !!};</script>
<script src="{!! vasset('js/site.js') !!}" defer></script>
<script src="{!! vasset('js/cselect.js') !!}" defer></script>
<script src="{!! vasset('js/motion.js') !!}" defer></script>
@yield('scripts')
<script src="{!! vasset('vendor/alpine.min.js') !!}" defer></script>
</body>
</html>
