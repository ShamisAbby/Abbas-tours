@extends('admin.layout')

@section('head')
{!! quill_assets() !!}
@endsection

@section('actions')
@if ($tour->exists && $tour->isPublic())<a class="btn btn-light btn-sm" href="{{ route('tours.show', $tour->slug) }}" target="_blank">{!! icon('eye', 'icon icon-sm') !!} View live</a>@endif
@endsection

@section('content')
@php use App\Models\Tour as Catalog; @endphp
@php
$t = $tour;
$checklist = is_array($t['checklist']) ? $t['checklist'] : json_list($t['checklist']);
$checklist = (array) fv('checklist', $checklist);
$catOpts = ['' => '— Select —'];
foreach ($categories as $c) {
    $catOpts[Catalog::REGIONS_EN[$c['region']] ?? 'Other'][$c['id']] = $c['name'];
}
$destOpts = ['' => '— None —'];
foreach ($destinations as $d) {
    $destOpts[Catalog::REGIONS_EN[$d['region']] ?? 'Other'][$d['id']] = $d['name'];
}
$imgs = fv('images', $images);
$imgs = array_map(fn ($i) => ['path' => $i['path'], 'alt' => $i['alt'] ?? '', 'thumb' => $i['thumb'] ?? media_variant($i['path'], 'thumb')], array_values(array_filter((array) $imgs, fn ($i) => !empty($i['path']))));
$manualDone = count(array_filter(array_intersect_key($checklist, Catalog::CHECKLIST)));
$autoDone = count(array_filter($checks));
$totalChecks = count(Catalog::CHECKLIST) + count($checks);
$tabErr = array_keys($errors->getMessages());
@endphp

<form method="post" action="{!! url($t['id'] ? 'admin/tours/' . $t['id'] : 'admin/tours') !!}" x-data="{ tab: '{!! in_array('tiers', $tabErr, true) || in_array('base_price', $tabErr, true) ? 'pricing' : 'general' !!}', mode: '{{ (string) fv('pricing_mode', $t['pricing_mode']) }}' }">
  @csrf
  <nav class="tabs">
    @foreach (['general' => 'General', 'content' => 'Content', 'itinerary' => 'Itinerary', 'pricing' => 'Pricing & options', 'photos' => 'Photos', 'info' => 'Inclusions, FAQs & info', 'seo' => 'SEO', 'verify' => 'Verification'] as $k => $l)
      <button type="button" :class="{ 'is-active': tab === '{!! $k !!}' }" @click="tab = '{!! $k !!}'">{!! $l !!}@if ($k === 'verify') <span class="count">{!! $manualDone + $autoDone !!}/{!! $totalChecks !!}</span>@endif</button>
    @endforeach
  </nav>

  <div class="split">
    <div>
      <!-- GENERAL -->
      <div class="card" x-show="tab === 'general'">
        <div x-data="slugField({{ json_encode((string) fv('slug', $t['slug'])) }})">
          {!! str_replace('<input ', '<input @input="fromTitle($event.target.value)" ', f_text('title', 'Title (German)', $t['title'], ['required' => true, 'maxlength' => 200])) !!}
          <div class="field"><label for="f_slug">URL <span class="hint">used in the address – changing it creates a redirect automatically</span></label><div class="input-group"><span>/touren/</span><input id="f_slug" name="slug" x-model="slug" @input="touched = true" pattern="[a-z0-9]+(-[a-z0-9]+)*"></div>@if ($err = error_for('slug'))<span class="error">{{ $err }}</span>@endif</div>
        </div>
        <div class="form-grid">
          {!! f_select('tour_type', 'Type', ['excursion' => 'Excursion / day tour', 'safari' => 'Safari / multi-day'], $t['tour_type']) !!}
          {!! f_select('region', 'Region', Catalog::REGIONS_EN, $t['region']) !!}
          {!! f_select('category_id', 'Category', $catOpts, (string) $t['category_id']) !!}
          {!! f_select('destination_id', 'Destination', $destOpts, (string) $t['destination_id']) !!}
          {!! f_text('duration', 'Duration (German)', $t['duration'], ['placeholder' => 'z. B. Ca. 4 Stunden / 3 Tage']) !!}
          {!! f_text('sort_order', 'Sort order', (string) $t['sort_order'], ['type' => 'number']) !!}
        </div>
        {!! f_textarea('summary', 'Short description (German, max. 500)', $t['summary'], 3, 'Shown on tour cards and in search results', ['maxlength' => 500]) !!}
        <div class="form-grid">
          {!! f_switch('is_featured', 'Featured on the homepage', (bool) $t['is_featured']) !!}
          {!! f_text('featured_order', 'Featured order', (string) $t['featured_order'], ['type' => 'number']) !!}
        </div>
      </div>

      <!-- CONTENT -->
      <div class="card" x-show="tab === 'content'" x-cloak>
        {!! f_editor('description', 'Overview (German)', $t['description']) !!}
        {!! f_textarea('highlights', 'Highlights', $t['highlights'], 5, 'one per line') !!}
        {!! f_textarea('departure_info', 'Departure / pick-up information', $t['departure_info'], 3) !!}
      </div>

      <!-- ITINERARY -->
      <div class="card" x-show="tab === 'itinerary'" x-cloak x-data="repeater({{ json_encode(array_values((array) fv('itinerary', $itinerary))) }}, { day_number: '', title: '', description: '' })">
        <div class="card-head"><h2>Day-by-day / step-by-step itinerary</h2><button type="button" class="btn btn-light btn-sm" @click="add()">{!! icon('plus', 'icon icon-sm') !!} Add step</button></div>
        <template x-for="(row, i) in rows" :key="row._k">
          <div class="rep-row">
            <div class="rep-tools"><button type="button" class="icon-btn" @click="move(i, -1)" title="Up">{!! icon('arrow-up', 'icon icon-xs') !!}</button><button type="button" class="icon-btn is-danger" @click="remove(i)" title="Remove">{!! icon('trash', 'icon icon-xs') !!}</button></div>
            <div class="rep-inline" style="grid-template-columns: 90px 1fr; padding-right: 80px">
              <div class="field"><label>Day</label><input type="number" min="1" :name="`itinerary[${i}][day_number]`" x-model="row.day_number" :placeholder="i + 1"></div>
              <div class="field"><label>Title</label><input :name="`itinerary[${i}][title]`" x-model="row.title"></div>
            </div>
            <div class="field" style="margin-top:10px"><label>Description</label><textarea rows="3" :name="`itinerary[${i}][description]`" x-model="row.description"></textarea></div>
          </div>
        </template>
        <p class="muted small" x-show="!rows.length">No itinerary yet. Optional for short excursions.</p>
      </div>

      <!-- PRICING -->
      <div class="card" x-show="tab === 'pricing'" x-cloak>
        <div class="field"><span class="label">Pricing model</span>
          <label class="check"><input type="radio" name="pricing_mode" value="on_request" x-model="mode"> Price on request <span class="muted">— shown as „Preis auf Anfrage“</span></label>
          <label class="check"><input type="radio" name="pricing_mode" value="per_person" x-model="mode"> One price per person</label>
          <label class="check"><input type="radio" name="pricing_mode" value="group_tiers" x-model="mode"> Group-size pricing <span class="muted">— different rate depending on the number of participants (safaris)</span></label>
        </div>
        <div x-show="mode === 'per_person'">{!! f_text('base_price', 'Price per person (EUR)', $t['base_price'] !== null ? (string) $t['base_price'] : '', ['type' => 'number', 'step' => '0.01', 'min' => '0']) !!}</div>
        <div x-show="mode === 'group_tiers'" x-data="repeater({{ json_encode(array_values((array) fv('tiers', $tiers))) }}, { min_people: '', max_people: '', price: '' })">
          {!! f_select('tier_price_type', 'Tier prices are…', ['per_person' => 'per person (total = rate × participants)', 'per_group' => 'a total for the whole group'], $t['tier_price_type']) !!}
          <div class="alert is-info small">{!! icon('info', 'icon icon-sm') !!}<span>Enter the rates exactly as listed in <strong>Safaris.pdf</strong>. Example: 1–1, 2–2, 3–3, 4–4, 5–5 and 6+ (leave "to" empty). The total is never calculated by multiplying a single price.</span></div>
          @if ($err = error_for('tiers'))<div class="alert is-error small">{{ $err }}</div>@endif
          <template x-for="(row, i) in rows" :key="row._k">
            <div class="rep-inline" style="grid-template-columns: 1fr 1fr 1.3fr 40px; margin-bottom: 8px">
              <div class="field"><label x-show="i === 0">From (people)</label><input type="number" min="1" :name="`tiers[${i}][min_people]`" x-model="row.min_people"></div>
              <div class="field"><label x-show="i === 0">To (empty = and more)</label><input type="number" min="1" :name="`tiers[${i}][max_people]`" x-model="row.max_people"></div>
              <div class="field"><label x-show="i === 0">Price (EUR)</label><input type="number" min="0" step="0.01" :name="`tiers[${i}][price]`" x-model="row.price"></div>
              <button type="button" class="icon-btn is-danger" @click="remove(i)" title="Remove">{!! icon('trash', 'icon icon-xs') !!}</button>
            </div>
          </template>
          <div class="btn-row"><button type="button" class="btn btn-light btn-sm" @click="add()">{!! icon('plus', 'icon icon-sm') !!} Add tier</button>
            <button type="button" class="btn btn-ghost btn-sm" x-show="!rows.length" @click="[1,2,3,4,5].forEach(n => rows.push({_k: Math.random(), min_people: n, max_people: n, price: ''})); rows.push({_k: Math.random(), min_people: 6, max_people: '', price: ''})">Create 1 / 2 / 3 / 4 / 5 / 6+ rows</button></div>
        </div>
        <div class="form-grid" style="margin-top:14px">
          {!! f_text('min_participants', 'Minimum participants', (string) $t['min_participants'], ['type' => 'number', 'min' => 1]) !!}
          {!! f_text('max_participants', 'Maximum participants', (string) $t['max_participants'], ['type' => 'number', 'min' => 1]) !!}
        </div>
        {!! f_textarea('price_notes', 'Price notes (German, shown under the prices)', $t['price_notes'], 2, 'e.g. season, currency or park fee conditions from the price list') !!}

        <hr class="divider">
        <div x-data="repeater({{ json_encode(array_values((array) fv('options', $options))) }}, { id: '', name: '', description: '', price: '', price_type: 'per_person', is_active: 1 })">
          <div class="card-head"><h2>Available options / add-ons</h2><button type="button" class="btn btn-light btn-sm" @click="add()">{!! icon('plus', 'icon icon-sm') !!} Add option</button></div>
          <template x-for="(row, i) in rows" :key="row._k">
            <div class="rep-row">
              <input type="hidden" :name="`options[${i}][id]`" :value="row.id">
              <div class="rep-tools"><button type="button" class="icon-btn is-danger" @click="remove(i)">{!! icon('trash', 'icon icon-xs') !!}</button></div>
              <div class="rep-inline" style="grid-template-columns: 2fr 1fr 1.2fr; padding-right: 44px">
                <div class="field"><label>Name (German)</label><input :name="`options[${i}][name]`" x-model="row.name"></div>
                <div class="field"><label>Price (EUR)</label><input type="number" step="0.01" min="0" :name="`options[${i}][price]`" x-model="row.price"></div>
                <div class="field"><label>Charged</label><select :name="`options[${i}][price_type]`" x-model="row.price_type"><option value="per_person">per person</option><option value="per_booking">once per booking</option></select></div>
              </div>
              <div class="field" style="margin-top:10px"><label>Description</label><input :name="`options[${i}][description]`" x-model="row.description"></div>
              <label class="check"><input type="checkbox" value="1" :name="`options[${i}][is_active]`" :checked="row.is_active == 1" @change="row.is_active = $event.target.checked ? 1 : 0"> Available for booking</label>
            </div>
          </template>
          <p class="muted small" x-show="!rows.length">No options. Customers can still describe wishes in the booking form.</p>
        </div>
      </div>

      <!-- PHOTOS -->
      <div class="card" x-show="tab === 'photos'" x-cloak>
        {!! f_image('image', 'Main photo (cards & social sharing)', $t['image']) !!}
        <div class="field" x-data="galleryField({{ json_encode($imgs) }})"><span class="label">Photo gallery <span class="hint">drag-free ordering with the arrows; add alt text for SEO & accessibility</span></span>
          <div class="gallery-list">
            <template x-for="(it, i) in items" :key="it.path + i">
              <div class="gallery-item">
                <img :src="it.thumb" alt="">
                <input type="hidden" :name="`images[${i}][path]`" :value="it.path">
                <div class="gi-bar"><input :name="`images[${i}][alt]`" x-model="it.alt" placeholder="Alt text (German)"></div>
                <div class="gi-bar"><button type="button" class="icon-btn" @click="move(i, -1)">{!! icon('chevron-left', 'icon icon-xs') !!}</button><button type="button" class="icon-btn" @click="move(i, 1)">{!! icon('chevron-right', 'icon icon-xs') !!}</button><button type="button" class="icon-btn is-danger" @click="remove(i)" style="margin-left:auto">{!! icon('trash', 'icon icon-xs') !!}</button></div>
              </div>
            </template>
            <button type="button" class="add-tile" @click="add()">{!! icon('plus') !!} Add photos</button>
          </div>
        </div>
      </div>

      <!-- INFO -->
      <div class="card" x-show="tab === 'info'" x-cloak>
        <div class="form-grid">
          {!! f_textarea('included', "What's included", $t['included'], 6, 'one per line') !!}
          {!! f_textarea('excluded', 'Not included', $t['excluded'], 6, 'one per line') !!}
        </div>
        {!! f_editor('practical_info', 'Practical information (German)', $t['practical_info'], null, true) !!}
        <div x-data="repeater({{ json_encode(array_values((array) fv('faqs', $faqs))) }}, { question: '', answer: '' })">
          <div class="card-head"><h2>Tour FAQs</h2><button type="button" class="btn btn-light btn-sm" @click="add()">{!! icon('plus', 'icon icon-sm') !!} Add question</button></div>
          <template x-for="(row, i) in rows" :key="row._k">
            <div class="rep-row">
              <div class="rep-tools"><button type="button" class="icon-btn" @click="move(i, -1)">{!! icon('arrow-up', 'icon icon-xs') !!}</button><button type="button" class="icon-btn is-danger" @click="remove(i)">{!! icon('trash', 'icon icon-xs') !!}</button></div>
              <div class="field" style="padding-right:80px"><label>Question</label><input :name="`faqs[${i}][question]`" x-model="row.question"></div>
              <div class="field"><label>Answer</label><textarea rows="3" :name="`faqs[${i}][answer]`" x-model="row.answer"></textarea></div>
            </div>
          </template>
        </div>
        <div class="field"><label>Related tours <span class="hint">shown under "Ähnliche Erlebnisse" (otherwise chosen automatically)</span></label>
          <select name="related[]" multiple size="6">@foreach ($allTours as $o)<option value="{!! (int) $o['id'] !!}"{!! in_array((int) $o['id'], array_map('intval', (array) fv('related', $related)), true) ? ' selected' : '' !!}>{{ $o['title'] }}</option>@endforeach</select>
        </div>
      </div>

      <!-- SEO -->
      <div class="card" x-show="tab === 'seo'" x-cloak>
        {!! f_text('seo_title', 'SEO title', $t['seo_title'], ['maxlength' => 190], 'leave empty to use the tour title · ideal 50–60 characters') !!}
        {!! f_textarea('seo_description', 'Meta description', $t['seo_description'], 3, 'ideal 140–160 characters; leave empty to use the short description', ['maxlength' => 300]) !!}
        <div class="alert is-info small">{!! icon('info', 'icon icon-sm') !!}<span>Structured data (TouristTrip, Offer only when a real price exists, FAQPage when FAQs exist, BreadcrumbList) is generated automatically.</span></div>
      </div>

      <!-- VERIFICATION -->
      <div class="card" x-show="tab === 'verify'" x-cloak>
        <div class="card-head"><h2>Verification checklist</h2>{!! $t['verified_at'] ? pill('verified', 'Verified ' . en_date($t['verified_at'])) : pill('pending', 'Not verified') !!}</div>
        <p class="muted small">A tour is only visible on the website when it is <strong>published</strong> and <strong>every item below is checked</strong>. If an item is unticked later, the tour is hidden again automatically.</p>
        <h3 class="section-title">Checked by an administrator</h3>
        @foreach (Catalog::CHECKLIST as $key => $label)
          <label class="check"><input type="checkbox" name="checklist[{!! $key !!}]" value="1"{!! !empty($checklist[$key]) ? ' checked' : '' !!}> {{ $label }}</label>
        @endforeach
        <h3 class="section-title" style="margin-top:16px">Automatic checks (on the last saved version)</h3>
        <ul class="checklist">@foreach ($checks as $label => $ok)<li><span class="{!! $ok ? 'ok' : 'no' !!}">{!! icon($ok ? 'check' : 'x', 'icon icon-sm') !!}</span>{{ $label }}</li>@endforeach</ul>
      </div>

      <div class="card" x-show="tab === 'general'">
        {!! f_textarea('admin_notes', 'Internal notes (never shown publicly)', $t['admin_notes'], 3) !!}
      </div>
    </div>

    <aside>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:12px">Publish</h2>
        <div class="progress" style="margin-bottom:8px"><span style="width:{!! round(($manualDone + $autoDone) / $totalChecks * 100) !!}%"></span></div>
        <p class="small muted">{!! $manualDone + $autoDone !!} of {!! $totalChecks !!} checks complete · <button type="button" class="link small" @click="tab = 'verify'">open checklist</button></p>
        {!! f_select('status', 'Status', ['draft' => 'Draft (hidden)', 'published' => 'Published (visible once verified)'], $t['status']) !!}
        @if ($t['id'])<p class="small muted">Visible on website: <strong>{{ $t->isPublic() ? 'Yes' : 'No' }}</strong>{!! $bookingCount ? ' · ' . $bookingCount . ' booking(s)' : '' !!}</p>@endif
        <button class="btn btn-primary" style="width:100%">{!! icon('check', 'icon icon-sm') !!} Save tour</button>
      </div>
      @if ($t['admin_notes'] && str_contains((string) $t['admin_notes'], 'SEED'))<div class="alert is-warning small">{!! icon('alert', 'icon icon-sm') !!}<span>{!! nl2br(e($t['admin_notes'])) !!}</span></div>@endif
    </aside>
  </div>
</form>
@endsection
