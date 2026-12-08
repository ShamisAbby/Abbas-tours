    <form method="post" action="{!! $f->exists ? route('admin.faqs.update', $f) : route('admin.faqs.store') !!}">
      @csrf
      {!! f_text('question', 'Question (German)', $f['question'], ['required' => true]) !!}
      {!! f_textarea('answer', 'Answer (German)', $f['answer'], 4) !!}
      <div class="form-grid">
        {!! f_text('group_name', 'Topic group', $f['group_name'], ['list' => 'faq-groups']) !!}
        {!! f_text('sort_order', 'Order', (string) $f['sort_order'], ['type' => 'number']) !!}
      </div>
      {!! f_switch('is_visible', 'Visible on the FAQ page', (bool) $f['is_visible']) !!}
      <div class="form-actions"><button class="btn btn-primary btn-sm">{!! $f->exists ? 'Save' : 'Add question' !!}</button></div>
    </form>
