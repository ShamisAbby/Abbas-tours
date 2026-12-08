@php use App\Models\Tour as Catalog; @endphp
    <form method="post" action="{!! $c->exists ? route('admin.categories.update', $c) : route('admin.categories.store') !!}" class="form-grid">
      @csrf
      {!! f_text('name', 'Name (German)', $c['name'], ['required' => true]) !!}
      {!! f_text('slug', 'URL slug', $c['slug'], [], 'empty = from name') !!}
      {!! f_select('region', 'Region', Catalog::REGIONS_EN, $c['region']) !!}
      {!! f_text('sort_order', 'Order', (string) $c['sort_order'], ['type' => 'number']) !!}
      <div class="full">{!! f_textarea('description', 'Description (German)', $c['description'], 3) !!}</div>
      {!! f_image('image', 'Image', $c['image']) !!}
      {!! f_switch('is_visible', 'Visible on the website', (bool) $c['is_visible']) !!}
      {!! f_text('seo_title', 'SEO title', $c['seo_title']) !!}
      {!! f_text('seo_description', 'Meta description', $c['seo_description']) !!}
      <div class="form-actions full"><button class="btn btn-primary btn-sm">{!! $c->exists ? 'Save' : 'Create category' !!}</button></div>
    </form>
