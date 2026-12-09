@extends('admin.layout')

@section('actions')
<a class="btn btn-light btn-sm" href="{!! url('/') !!}" target="_blank">{!! icon('eye', 'icon icon-sm') !!} View homepage</a>
@endsection

@section('content')
<form method="post" action="{!! url('admin/homepage/order') !!}" x-data="{ rows: {{ json_encode($sections->map(fn ($s) => ['id' => (int) $s['id'], 'label' => $s['label'], 'title' => str_limit($s['title'], 60), 'visible' => (bool) $s['is_visible']])->values()) }}, dragFrom: null, before: null, start(i, e) { this.dragFrom = i; this.before = JSON.stringify(this.rows); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', String(i)); const tr = e.target.closest('tr'); if (tr) e.dataTransfer.setDragImage(tr, 24, 24); }, over(i) { if (this.dragFrom === null || this.dragFrom === i) return; flipList(this.$refs.body, () => { const r = this.rows.splice(this.dragFrom, 1)[0]; this.rows.splice(i, 0, r); this.dragFrom = i; }); }, end() { if (this.before && JSON.stringify(this.rows) !== this.before) { const prev = JSON.parse(this.before); adminNotify('Section moved. Remember to save the order.', false, { label: 'Undo', run: () => flipList(this.$refs.body, () => { this.rows = prev; }) }); } this.dragFrom = null; this.before = null; }, move(i, d) { const j = i + d; if (j < 0 || j >= this.rows.length) return; const t = this.rows[i]; this.rows[i] = this.rows[j]; this.rows[j] = t; } }">
  @csrf
  <p class="muted">Reorder sections, switch them on or off, and open a section to edit its texts, images, buttons and featured tours.</p>
  <div class="card card-flush">
    <table class="table">
      <thead><tr><th style="width:90px">Order</th><th>Section</th><th>Visible</th><th></th></tr></thead>
      <tbody x-ref="body">
        <template x-for="(s, i) in rows" :key="s.id">
          <tr :data-id="s.id" :class="{ 'is-dragging': dragFrom === i }" @dragover.prevent="over(i)" @drop.prevent>
            <td><input type="hidden" name="order[]" :value="s.id"><div class="btn-row"><span class="drag-handle" draggable="true" @dragstart="start(i, $event)" @dragend="end()" title="Drag to reorder" aria-hidden="true"><span class="drag-dots"></span></span><button type="button" class="icon-btn" @click="move(i, -1)" :disabled="i === 0">{!! icon('arrow-up', 'icon icon-xs') !!}</button><button type="button" class="icon-btn" @click="move(i, 1)" :disabled="i === rows.length - 1" style="transform:rotate(180deg)">{!! icon('arrow-up', 'icon icon-xs') !!}</button></div></td>
            <td><strong x-text="s.label"></strong><span class="sub" x-text="s.title"></span></td>
            <td><label class="switch"><input type="checkbox" name="visible[]" :value="String(s.id)" x-model="s.visible"></label></td>
            <td class="actions"><a class="btn btn-light btn-sm" :href="`{!! url('admin/homepage') !!}/${s.id}`">{!! icon('edit', 'icon icon-sm') !!} Edit</a></td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
  <div class="sticky-actions"><button class="btn btn-primary">Save order & visibility</button></div>
</form>
@endsection
