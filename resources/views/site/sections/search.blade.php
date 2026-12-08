@php
use App\Services\Catalog;

$cats = Catalog::publicCategories();
$dests = Catalog::publicDestinations();
@endphp
<section class="section search-section">
  <div class="dot-map" aria-hidden="true"></div>
  <div class="container">
    <div class="section-head is-center">
      @if ($s['eyebrow'])<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
      <h2 class="h-display">{{ $s['title'] }}</h2>
    </div>
    <form class="search-panel" action="{!! url('touren') !!}" method="get" role="search">
      <label class="search-field">
        <span>Reiseziel</span>
        <span class="select"><select name="reiseziel"><option value="">Alle Reiseziele</option>@foreach ($dests as $d)<option value="{{ $d['slug'] }}">{{ $d['name'] }}</option>@endforeach</select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      </label>
      <label class="search-field">
        <span>Art der Reise</span>
        <span class="select"><select name="kategorie"><option value="">Alle Erlebnisse</option>@foreach ($cats as $c)<option value="{{ $c['slug'] }}">{{ $c['name'] }}</option>@endforeach</select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      </label>
      <label class="search-field">
        <span>Dauer</span>
        <span class="select"><select name="dauer"><option value="">Beliebig</option><option value="halbtag">Halbtag / Stunden</option><option value="tag">Ganztägig</option><option value="mehrtaegig">Mehrere Tage</option></select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      </label>
      <label class="search-field">
        <span>Region</span>
        <span class="select"><select name="region"><option value="">Sansibar & Tansania</option><option value="zanzibar">Sansibar</option><option value="tanzania">Tansania (Festland)</option></select>{!! icon('chevron-down', 'icon icon-xs') !!}</span>
      </label>
      <button class="btn btn-primary search-btn" type="submit">{!! icon('search', 'icon icon-sm') !!} Suchen</button>
    </form>
  </div>
</section>
