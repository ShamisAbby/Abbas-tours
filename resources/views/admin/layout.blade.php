@php
use App\Services\Settings;

$user = admin();
$company = Settings::companyName();
$path = '/'.trim(request()->path(), '/');
$active = fn (string $p) => $p === '/admin' ? $path === '/admin' : str_starts_with($path, $p);
$counts = [
    'bookings' => admin_can('bookings') ? \App\Models\Booking::query()->whereIn('status', ['received', 'under_review'])->count() : 0,
    'inquiries' => admin_can('inquiries') ? \App\Models\Inquiry::query()->where('status', 'new')->count() : 0,
    'reviews' => admin_can('reviews') ? \App\Models\Review::query()->where('status', 'pending')->count() : 0,
];
$nav = [
    '' => [
        ['/admin', 'Dashboard', 'home', null, null],
        ['/admin/bookings', 'Bookings', 'calendar', 'bookings', $counts['bookings']],
        ['/admin/inquiries', 'Inquiries', 'inbox', 'inquiries', $counts['inquiries']],
        ['/admin/reviews', 'Reviews', 'star', 'reviews', $counts['reviews']],
    ],
    'Catalogue' => [
        ['/admin/tours', 'Tours & safaris', 'compass', 'tours', null],
        ['/admin/categories', 'Categories', 'tag', 'tours', null],
        ['/admin/destinations', 'Destinations', 'map', 'tours', null],
        ['/admin/faqs', 'General FAQs', 'info', 'tours', null],
    ],
    'Content' => [
        ['/admin/blog', 'Blog', 'book', 'blog', null],
        ['/admin/homepage', 'Homepage', 'layers', 'content', null],
        ['/admin/pages', 'Pages', 'grid', 'content', null],
        ['/admin/menus', 'Menus', 'menu', 'content', null],
        ['/admin/media', 'Media library', 'image', 'media', null],
        ['/admin/redirects', 'Redirects', 'route', 'content', null],
    ],
    'Insights' => [
        ['/admin/analytics', 'Analytics', 'chart', 'analytics', null],
        ['/admin/email-logs', 'Email logs', 'mail', 'email_logs', null],
    ],
    'Administration' => [
        ['/admin/settings', 'Settings', 'settings', 'settings', null],
        ['/admin/users', 'Administrators', 'users', 'users', null],
        ['/admin/activity', 'Activity log', 'activity', 'activity', null],
        ['/admin/system', 'System', 'tool', 'system', null],
    ],
];
@endphp<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ ($title ?? 'Dashboard') . ' · Admin · ' . $company }}</title>
<link rel="icon" href="{{ favicon_url() }}">
<link rel="stylesheet" href="{!! vasset('css/cselect.css') !!}">
<link rel="stylesheet" href="{!! vasset('css/admin.css') !!}">
@yield('head')
</head>
<body x-data="admin()" @keydown.escape.window="closeAll()">
<div class="shell">
  <aside class="sidebar" :class="{ 'is-open': moreOpen }">
    <a class="sb-brand" href="{!! url('admin') !!}">{!! admin_mark() !!}<span><strong>{{ $company }}</strong><small>Admin dashboard</small></span></a>
    <nav class="sb-nav" aria-label="Admin navigation" data-sb-nav>
      @foreach (array_filter(array_map(fn ($items) => array_filter($items, fn ($i) => $i[3] === null || admin_can($i[3])), $nav)) as $group => $items)
        @if ($group)<p class="sb-group">{{ $group }}</p>@endif
        @foreach ($items as [$href, $label, $ic, $perm, $badge])
          <a href="{!! url(ltrim($href, '/')) !!}" class="{!! $active($href) ? 'is-active' : '' !!}">{!! icon($ic) !!}<span>{{ $label }}</span>@if ($badge)<em class="badge">{!! (int) $badge !!}</em>@endif</a>
        @endforeach
      @endforeach
    </nav>
    <div class="sb-foot">
      <a href="{!! url('/') !!}" target="_blank" rel="noopener">{!! icon('globe') !!}<span>View website</span></a>
    </div>
  </aside>
  <div class="sb-backdrop" x-show="moreOpen" x-cloak @click="moreOpen = false" x-transition.opacity></div>

  <div class="main">
    <header class="topbar">
      <div class="tb-title">
        @if (!empty($back))<a class="tb-back" href="{{ url($back) }}" aria-label="Back">{!! icon('chevron-left') !!}</a>@endif
        <h1>{{ $title ?? 'Dashboard' }}</h1>
      </div>
      <div class="tb-actions">
        @yield('actions')
        @php $alerts = array_filter([
          ['Bookings waiting for review', 'admin/bookings', 'calendar', $counts['bookings']],
          ['New inquiries', 'admin/inquiries', 'inbox', $counts['inquiries']],
          ['Reviews to approve', 'admin/reviews', 'star', $counts['reviews']],
        ], fn ($a) => $a[3] > 0); $alertTotal = array_sum(array_column($alerts, 3)); @endphp
        <div class="tb-bell" x-data="{ open: false }" @click.outside="open = false">
          <button type="button" class="bell-btn" @click="open = !open" aria-label="Notifications{!! $alertTotal ? ' (' . $alertTotal . ' new)' : '' !!}">{!! icon('bell') !!}@if ($alertTotal)<em class="bell-count">{!! $alertTotal > 99 ? '99+' : $alertTotal !!}</em>@endif</button>
          <div class="menu bell-menu" x-show="open" x-cloak x-transition.origin.top.right>
            <p class="menu-head"><strong>Notifications</strong><small>{!! $alertTotal ? $alertTotal . ' item' . ($alertTotal === 1 ? '' : 's') . ' need your attention' : 'You are all caught up' !!}</small></p>
            @foreach ($alerts as [$label, $href, $ic, $n])<a href="{!! url($href) !!}">{!! icon($ic) !!} <span>{{ $label }}</span><em class="badge">{!! (int) $n !!}</em></a>@endforeach
            @if (!$alerts)<p class="bell-empty">{!! icon('check') !!} Nothing new right now.</p>@endif
          </div>
        </div>
        <div class="tb-user" x-data="{ open: false }" @click.outside="open = false">
          <button type="button" class="avatar-btn" @click="open = !open" aria-label="Account menu">
            @if ($user['avatar'])<img src="{{ media_url($user['avatar']) }}" alt="">@else<span>{{ mb_strtoupper(mb_substr($user['name'], 0, 1)) }}</span>@endif
          </button>
          <div class="menu" x-show="open" x-cloak x-transition.origin.top.right>
            <p class="menu-head"><strong>{{ $user['name'] }}</strong><small>{{ $user->role_label }}</small></p>
            <a href="{!! url('admin/profile') !!}">{!! icon('user') !!} My profile</a>
            <a href="{!! url('/') !!}" target="_blank" rel="noopener">{!! icon('globe') !!} View website</a>
            <form method="post" action="{!! url('admin/logout') !!}">@csrf<button type="submit">{!! icon('logout') !!} Sign out</button></form>
          </div>
        </div>
      </div>
    </header>

    <main class="content">
      @if ($m = session('success'))<div class="alert is-success" x-data="{ show: true }" x-show="show">{!! icon('check') !!}<span>{{ $m }}</span><button type="button" @click="show = false" aria-label="Dismiss">{!! icon('close', 'icon icon-sm') !!}</button></div>@endif
      @if ($m = session('error'))<div class="alert is-error" x-data="{ show: true }" x-show="show">{!! icon('alert') !!}<span>{{ $m }}</span><button type="button" @click="show = false" aria-label="Dismiss">{!! icon('close', 'icon icon-sm') !!}</button></div>@endif
      @if ($m = session('warning'))<div class="alert is-warning">{!! icon('info') !!}<span>{{ $m }}</span></div>@endif
      @yield('content')
    </main>
  </div>
</div>

<!-- Mobile bottom tab bar -->
<nav class="tabbar" aria-label="Quick navigation">
  <a href="{!! url('admin') !!}" class="{!! $path === '/admin' ? 'is-active' : '' !!}">{!! icon('home') !!}<span>Home</span></a>
  @if (admin_can('bookings'))<a href="{!! url('admin/bookings') !!}" class="{!! $active('/admin/bookings') ? 'is-active' : '' !!}">{!! icon('calendar') !!}<span>Bookings</span>@if ($counts['bookings'])<em class="badge">{!! $counts['bookings'] !!}</em>@endif</a>@endif
  @if (admin_can('inquiries'))<a href="{!! url('admin/inquiries') !!}" class="{!! $active('/admin/inquiries') ? 'is-active' : '' !!}">{!! icon('inbox') !!}<span>Inbox</span>@if ($counts['inquiries'])<em class="badge">{!! $counts['inquiries'] !!}</em>@endif</a>@endif
  @if (admin_can('tours'))<a href="{!! url('admin/tours') !!}" class="{!! $active('/admin/tours') ? 'is-active' : '' !!}">{!! icon('compass') !!}<span>Tours</span></a>@endif
  <button type="button" @click="moreOpen = true" :class="{ 'is-active': moreOpen }">{!! icon('more') !!}<span>More</span></button>
</nav>

<!-- Confirmation dialog for destructive / important actions -->
<div class="dialog" x-show="confirm.open" x-cloak x-transition.opacity role="alertdialog" aria-modal="true" aria-labelledby="dlg-title">
  <div class="dialog-backdrop" @click="confirm.open = false"></div>
  <div class="dialog-panel" x-show="confirm.open" x-transition.scale.95>
    <span class="dialog-icon" :class="confirm.danger ? 'is-danger' : ''">{!! icon('alert') !!}</span>
    <h2 id="dlg-title" x-text="confirm.title"></h2>
    <p x-text="confirm.message"></p>
    <div class="dialog-actions">
      <button type="button" class="btn btn-light" @click="confirm.open = false">Cancel</button>
      <button type="button" class="btn" :class="confirm.danger ? 'btn-danger' : 'btn-primary'" x-text="confirm.label" @click="confirmGo()" x-ref="confirmBtn"></button>
    </div>
  </div>
</div>

<!-- Media picker -->
<div class="dialog" x-show="picker.open" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="Media library">
  <div class="dialog-backdrop" @click="picker.open = false"></div>
  <div class="dialog-panel is-wide">
    <div class="picker-head">
      <h2>Choose image</h2>
      <input type="search" placeholder="Search…" x-model.debounce.300ms="picker.q" @input="loadMedia()">
      <label class="btn btn-primary btn-sm">{!! icon('upload', 'icon icon-sm') !!} Upload<input type="file" accept="image/*" multiple hidden @change="pickerUpload($event)"></label>
      <button type="button" class="icon-btn" @click="picker.open = false" aria-label="Close">{!! icon('close') !!}</button>
    </div>
    <p class="muted small" x-show="picker.uploading">Uploading…</p>
    <div class="picker-grid" @scroll.passive="pickerScroll($el)">
      <template x-for="m in picker.items" :key="m.id">
        <button type="button" class="picker-item" @click="pickMedia(m)"><img :src="m.thumb" :alt="m.alt || ''"><span x-text="m.name"></span></button>
      </template>
      <p class="muted" x-show="!picker.items.length && !picker.loading">No images yet — upload one.</p>
      <p class="muted small picker-more" x-show="picker.loading && picker.items.length">Loading more…</p>
    </div>
  </div>
</div>

<div class="toast" x-show="toast.show" x-cloak x-transition role="status" :class="toast.error ? 'is-error' : ''" :style="`--toast-ms: ${toast.ms}ms`">
  <span x-text="toast.message"></span>
  <button type="button" class="toast-undo" x-show="toast.action" @click="toast.action && toast.action.run(); toast.show = false" x-text="toast.action ? toast.action.label : ''"></button>
  <span class="toast-bar" x-show="toast.show" :key="toast.stamp"></span>
</div>

<script>window.ADMIN = { base: {!! json_encode(url('admin')) !!}, token: {!! json_encode(csrf_token()) !!} };</script>
<script src="{!! vasset('js/pwtoggle.js') !!}" defer></script>
<script src="{!! vasset('js/admin.js') !!}"></script>
<script src="{!! vasset('js/cselect.js') !!}" defer></script>
@yield('scripts')
<script src="{!! vasset('vendor/alpine.min.js') !!}" defer></script>
</body>
</html>
