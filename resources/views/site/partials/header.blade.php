@php
use App\Services\Catalog;
use App\Services\Content;
use App\Services\Settings;

$menu = Content::menu('header');
$tree = Catalog::menuTree();
$company = Settings::companyName();
$logo = Settings::get('company_logo');
$topbar = $isHome ?? false ? (Settings::get('topbar_text') ?: '') : '';
$renderLink = function (array $item): string {
    $href = $item['url'] ? link_url($item['url']) : '#';
    $active = $item['url'] && !preg_match('#^https?://#', $item['url']) && is_active_path($item['url']) ? ' aria-current="page"' : '';
    return '<a href="' . e($href) . '"' . $active . ($item['new_tab'] ? ' target="_blank" rel="noopener"' : '') . '>' . e($item['label']) . '</a>';
};
@endphp
<header class="site-header" :class="{ 'is-stuck': scrolled }">
  @if ($topbar)
  <div class="topbar" x-data="{ open: true, init() { try { this.open = ! sessionStorage.getItem('topbar-closed'); } catch (e) {} }, close() { this.open = false; try { sessionStorage.setItem('topbar-closed', '1'); } catch (e) {} } }" x-show="open" x-cloak>
    <div class="topbar-in">
      <span class="topbar-text">{!! icon('star', 'icon icon-xs') !!}<span>{{ $topbar }}</span></span>
      @if ($l = Settings::get('topbar_link'))<a class="topbar-link" href="{{ link_url($l) }}">{{ Settings::get('topbar_link_label') ?: 'Mehr erfahren' }} {!! icon('arrow-right', 'icon icon-xs') !!}</a>@endif
    </div>
    <button type="button" class="topbar-x" @click="close()" aria-label="Hinweis schließen">{!! icon('x', 'icon icon-xs') !!}</button>
  </div>
  @endif
  <div class="container">
    <nav class="nav-card" aria-label="Hauptnavigation">
      <a class="brand" href="{!! url('/') !!}" aria-label="{{ $company }} – Startseite">
        @if ($logo)<img src="{{ media_url($logo) }}" alt="{{ $company }}" width="150" height="48">@else<span class="brand-mark">{!! icon('sun') !!}</span><span class="brand-text">{{ $company }}</span>@endif
      </a>
      <ul class="nav-links" data-indicator>
        @foreach ($menu as $item)
          @if ($item['link_type'] === 'tours_dropdown' && $tree)
          <li class="has-mega" x-data="{ open: false }" x-effect="open && $nextTick(() => fitMega($refs.mega))" @mouseenter="open = true" @mouseleave="open = false">
            <button type="button" class="nav-drop" :aria-expanded="open" @click="open = !open" @focus="open = true">{{ $item['label'] }} {!! icon('chevron-down', 'icon icon-xs') !!}</button>
            <div class="mega" x-ref="mega" x-show="open" x-transition:enter="mega-in" x-transition:enter-start="mega-from" x-transition:enter-end="mega-to" x-transition:leave="mega-out" x-transition:leave-start="mega-to" x-transition:leave-end="mega-from" x-cloak @click.outside="open = false">
              <a class="mega-feature" href="{!! url('ausfluege') !!}">
                {!! picture('assets/img/scenes/beach.jpg', '', 'medium', 'loading="lazy" aria-hidden="true"') !!}
                <span class="mega-feature-body">
                  <span class="mega-feature-kicker">Private Touren</span>
                  <span class="mega-feature-title">Ausflüge &amp; Safaris</span>
                  <span class="mega-feature-go">Alle ansehen {!! icon('arrow-up-right', 'icon icon-xs') !!}</span>
                </span>
              </a>
              <div class="mega-main">
                <div class="mega-grid">
                  @foreach ($tree as $cat)
                  <div class="mega-col">
                    <a class="mega-title" href="{!! url($cat['slug'] === 'spirituelle-reisen' ? 'spirituelle-reisen' : 'kategorie/' . $cat['slug']) !!}"><span>{{ $cat['name'] }}</span><em>{!! count($cat['tours']) !!}</em></a>
                    <ul>
                      @foreach (array_slice($cat['tours'], 0, 6) as $t)<li><a href="{!! url('touren/' . $t['slug']) !!}"><span>{{ $t['title'] }}</span>{!! icon('arrow-up-right', 'icon icon-xs') !!}</a></li>@endforeach
                      @if (count($cat['tours']) > 6)<li><a class="more" href="{!! url('kategorie/' . $cat['slug']) !!}"><span>Alle {!! count($cat['tours']) !!} anzeigen</span>{!! icon('arrow-up-right', 'icon icon-xs') !!}</a></li>@endif
                    </ul>
                  </div>
                  @endforeach
                </div>
                <div class="mega-foot"><a href="{!! url('ausfluege') !!}">Alle Ausflüge</a><a href="{!! url('safaris') !!}">Alle Safaris</a><a href="{!! url('spirituelle-reisen') !!}">Spirituelle Reisen</a></div>
              </div>
            </div>
          </li>
          @elseif ($item['children'])
          <li class="has-drop" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
            <button type="button" class="nav-drop" :aria-expanded="open" @click="open = !open">{{ $item['label'] }} {!! icon('chevron-down', 'icon icon-xs') !!}</button>
            <ul class="dropdown" x-show="open" x-transition.origin.top x-cloak @click.outside="open = false">
              @foreach ($item['children'] as $child)<li>{!! $renderLink($child) !!}</li>@endforeach
            </ul>
          </li>
          @elseif ($item['link_type'] !== 'tours_dropdown')
          <li>{!! $renderLink($item) !!}</li>
          @endif
        @endforeach
      </ul>
      <div class="nav-actions">
        @if ($phone = Settings::get('company_phone'))<a class="nav-icon" href="tel:{{ preg_replace('/[^+\d]/', '', $phone) }}" aria-label="Anrufen: {{ $phone }}">{!! icon('phone') !!}</a>@endif
        <button type="button" class="btn btn-primary btn-sm nav-cta" @click="openQuote()">Angebot anfordern</button>
        <button type="button" class="nav-burger" @click="mobileNav = !mobileNav" aria-label="Menü" :aria-expanded="mobileNav"><span class="burger" :class="{ 'is-open': mobileNav }" aria-hidden="true"><i></i><i></i><i></i></span></button>
      </div>
    </nav>
  </div>

  <!-- Mobile navigation: slides in from the side -->
  <div class="mnav-backdrop" x-show="mobileNav" x-transition.opacity x-cloak @click="mobileNav = false"></div>
  <aside class="mnav" :class="{ 'is-open': mobileNav }" aria-label="Mobiles Menü" x-cloak :inert="!mobileNav">
    <div class="mnav-head">
      <a class="brand" href="{!! url('/') !!}" aria-label="{{ $company }} – Startseite">@if ($logo)<img src="{{ media_url($logo) }}" alt="{{ $company }}" width="150" height="48">@else<span class="brand-text">{{ $company }}</span>@endif</a>
      <button type="button" class="nav-icon" @click="mobileNav = false" aria-label="Menü schließen">{!! icon('close') !!}</button>
    </div>
    <ul class="mnav-links">
      @foreach ($menu as $item)
        @if ($item['link_type'] === 'tours_dropdown' && $tree)
        <li x-data="{ open: false }">
          <button type="button" @click="open = !open" :aria-expanded="open">{{ $item['label'] }} {!! icon('chevron-down', 'icon icon-xs') !!}</button>
          <div x-show="open" class="mnav-sub">
            @foreach ($tree as $cat)
            <div x-data="{ sub: false }">
              <button type="button" class="mnav-cat" @click="sub = !sub">{{ $cat['name'] }} <span>{!! count($cat['tours']) !!}</span></button>
              <ul x-show="sub">
                @foreach ($cat['tours'] as $t)<li><a href="{!! url('touren/' . $t['slug']) !!}">{{ $t['title'] }}</a></li>@endforeach
              </ul>
            </div>
            @endforeach
          </div>
        </li>
        @elseif ($item['children'])
        <li x-data="{ open: false }">
          <button type="button" @click="open = !open">{{ $item['label'] }} {!! icon('chevron-down', 'icon icon-xs') !!}</button>
          <ul x-show="open" class="mnav-sub">@foreach ($item['children'] as $child)<li>{!! $renderLink($child) !!}</li>@endforeach</ul>
        </li>
        @elseif ($item['link_type'] !== 'tours_dropdown')
        <li>{!! $renderLink($item) !!}</li>
        @endif
      @endforeach
    </ul>
    <div class="mnav-foot">
      <button type="button" class="btn btn-primary btn-block" @click="mobileNav = false; openQuote()">Angebot anfordern</button>
      @if ($wa = whatsapp_link('Hallo, ich interessiere mich für Ihre Touren.'))<a class="btn btn-outline btn-block" href="{{ $wa }}" target="_blank" rel="noopener">{!! icon('whatsapp') !!} WhatsApp</a>@endif
      @if ($email = Settings::get('company_email'))<a class="mnav-contact" href="mailto:{{ $email }}">{!! icon('mail') !!} {{ $email }}</a>@endif
    </div>
  </aside>
</header>
