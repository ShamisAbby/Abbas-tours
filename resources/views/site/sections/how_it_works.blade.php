@php $steps = $s['data']['steps'] ?? []; @endphp
<section class="section steps-section">
  <div class="container">
    <div class="section-head is-center">
      @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
      <h2 class="h-display">{{ $s['title'] }}</h2>
      @if ($s['subtitle'])<p class="section-lead">{{ $s['subtitle'] }}</p>@endif
    </div>
    <ol class="steps">
      @foreach ($steps as $i => $st)
      <li class="step spot reveal">
        <span class="step-num">{!! str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) !!}</span>
        <h3 class="step-title">{{ $st['title'] ?? '' }}</h3>
        <p>{{ $st['text'] ?? '' }}</p>
      </li>
      @endforeach
    </ol>
  </div>
</section>
