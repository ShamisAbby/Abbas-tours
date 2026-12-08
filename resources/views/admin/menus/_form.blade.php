@php use App\Services\Content; @endphp
    <form method="post" action="{!! $m->exists ? route('admin.menus.update', $m) : route('admin.menus.store') !!}" class="form-grid" style="margin-top:10px">
      @csrf<input type="hidden" name="location" value="{{ $loc }}">
      {!! f_text('label', 'Label (German)', $m['label'], ['required' => true]) !!}
      {!! f_select('link_type', 'Type', $loc === 'header' ? Content::LINK_TYPES : ['url' => 'Link'], $m['link_type']) !!}
      {!! f_text('url', 'Link', $m['url'], ['list' => 'menu-links', 'placeholder' => 'e.g. safaris or https://…'], 'internal path or full URL') !!}
      @if ($loc === 'header'){!! f_select('parent_id', 'Show inside dropdown of', ['' => '— Top level —'] + $parents->where('id', '!=', $m->id)->pluck('label', 'id')->all(), (string) $m['parent_id']) !!}@endif
      {!! f_text('sort_order', 'Order', (string) $m['sort_order'], ['type' => 'number']) !!}
      <div>{!! f_switch('is_visible', 'Visible', (bool) $m['is_visible']) !!}{!! f_switch('new_tab', 'Open in new tab', (bool) $m['new_tab']) !!}</div>
      <div class="form-actions full"><button class="btn btn-primary btn-sm">{!! $m->exists ? 'Save' : 'Add item' !!}</button></div>
    </form>
