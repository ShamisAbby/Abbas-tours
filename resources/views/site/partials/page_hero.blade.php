@php $crumbs = seo()->crumbs(); @endphp
<section class="page-hero{!! !empty($image) ? ' has-image' : '' !!}">
  @if (!empty($image))<div class="page-hero-bg">{!! picture($image, '', 'full', 'aria-hidden="true"', true) !!}</div>@endif
  <div class="container page-hero-inner">
    @if ($crumbs)
    <nav class="breadcrumbs" aria-label="Brotkrumen">
      <a href="{!! url('/') !!}">Startseite</a>
      @foreach ($crumbs as $name => $link)<span aria-hidden="true">/</span>@if ($link)<a href="{!! url($link) !!}">{{ $name }}</a>@else<span aria-current="page">{{ str_limit($name, 60) }}</span>@endif @endforeach
    </nav>
    @endif
    @if (!empty($eyebrow))<p class="eyebrow">{{ $eyebrow }}</p>@endif
    <h1 class="page-title">{{ $title }}</h1>
    @if (!empty($intro))<p class="page-intro">{{ $intro }}</p>@endif
  </div>
</section>
