@php
use App\Services\Catalog;
use App\Services\Content;
use App\Services\Settings;

$company = Settings::companyName();
$explore = Content::menu('footer');
$legal = Content::menu('footer_legal');
$cats = Catalog::publicCategories()->take(7);
$socials = array_filter([
    'facebook' => Settings::get('social_facebook'), 'instagram' => Settings::get('social_instagram'),
    'tiktok' => Settings::get('social_tiktok'), 'youtube' => Settings::get('social_youtube'), 'tripadvisor' => Settings::get('social_tripadvisor'),
]);
@endphp
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand brand-light" href="{!! url('/') !!}">
        @if ($logo = Settings::get('company_logo_light') ?: Settings::get('company_logo'))<img src="{{ media_url($logo) }}" alt="{{ $company }}" width="150" height="48">@else<span class="brand-mark">{!! icon('sun') !!}</span><span class="brand-text">{{ $company }}</span>@endif
      </a>
      <p>{{ Settings::get('company_description') ?: Settings::get('company_tagline') }}</p>
      @if ($socials)
      <div class="socials">
        @foreach ($socials as $net => $link)<a href="{{ $link }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($net) }}">{!! icon($net) !!}</a>@endforeach
      </div>
      @endif
    </div>
    <div>
      <h2 class="footer-title">Entdecken</h2>
      <ul class="footer-links is-two-col">@foreach ($explore as $item)<li><a href="{{ link_url($item['url']) }}"{!! $item['new_tab'] ? ' target="_blank" rel="noopener"' : '' !!}>{{ $item['label'] }}</a></li>@endforeach</ul>
    </div>
    <div>
      <h2 class="footer-title">Erlebnisse</h2>
      <ul class="footer-links">
        @foreach ($cats as $c)<li><a href="{!! url($c['slug'] === 'spirituelle-reisen' ? 'spirituelle-reisen' : 'kategorie/' . $c['slug']) !!}">{{ $c['name'] }}</a></li>@endforeach
      </ul>
    </div>
    <div>
      <h2 class="footer-title">Kontakt</h2>
      <ul class="footer-contact">
        @if ($a = Settings::get('company_address'))<li>{!! icon('pin') !!}<span>{!! nl2br(e($a)) !!}</span></li>@endif
        @if ($p = Settings::get('company_phone'))<li>{!! icon('phone') !!}<a href="tel:{{ preg_replace('/[^+\d]/', '', $p) }}">{{ $p }}</a></li>@endif
        @if ($m = Settings::get('company_email'))<li>{!! icon('mail') !!}<a href="mailto:{{ $m }}">{{ $m }}</a></li>@endif
        @if ($wa = whatsapp_link('Hallo!'))<li>{!! icon('whatsapp') !!}<a href="{{ $wa }}" target="_blank" rel="noopener">WhatsApp schreiben</a></li>@endif
      </ul>
      <button type="button" class="btn btn-primary btn-sm" @click="openQuote()">Angebot anfordern</button>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container footer-bottom-inner">
      <p>© {!! date('Y') !!} {{ $company }}. Alle Rechte vorbehalten.</p>
      <ul class="footer-legal">@foreach ($legal as $item)<li><a href="{{ link_url($item['url']) }}">{{ $item['label'] }}</a></li>@endforeach</ul>
      <p class="credit">Website entwickelt von <a href="https://shamisaziz.com" target="_blank" rel="nofollow noopener">Shamis Aziz</a></p>
    </div>
  </div>
</footer>
