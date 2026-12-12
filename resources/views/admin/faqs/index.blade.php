@extends('admin.layout')

@section('content')
<datalist id="faq-groups">@foreach ($groups as $g)<option value="{{ $g }}">@endforeach</datalist>
<details class="card new-cat">
  <summary><span class="nc-plus">{!! icon('plus', 'icon icon-sm') !!}</span><span class="nc-text"><strong>New question</strong><small>Shown on the FAQ page of the website</small></span><span class="nc-chev">{!! icon('chevron-down', 'icon icon-sm') !!}</span></summary>
  <div class="nc-body">@include('admin.faqs._form', ['f' => new \App\Models\Faq(['group_name' => 'Allgemein', 'sort_order' => count($rows), 'is_visible' => true])])</div>
</details>
@php $current = null; $groupCounts = collect($rows)->countBy(fn ($r) => $r['group_name'])->all(); @endphp
@foreach ($rows as $f)
@if ($f['group_name'] !== $current) @php $current = $f['group_name']; @endphp<h2 class="faq-group">{{ $current ?: 'Allgemein' }} <span class="count">{!! (int) ($groupCounts[$current] ?? 0) !!}</span></h2>@endif
<div class="card faq-item" :class="{ 'is-editing': edit }" x-data="{ edit: false }">
  <div class="faq-head"><strong>{{ $f['question'] }}</strong><div class="btn-row">{!! $f['is_visible'] ? '' : pill('inactive', 'Hidden') !!}<button type="button" class="icon-btn" @click="edit = !edit">{!! icon('edit', 'icon icon-sm') !!}</button><form method="post" action="{!! url('admin/faqs/' . $f['id'] . '/delete') !!}" data-confirm="Delete this question?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form></div></div>
  <p class="faq-answer" x-show="!edit">{{ str_limit($f['answer'], 220) }}</p>
  <div class="faq-edit" x-show="edit" x-cloak>@include('admin.faqs._form', ['f' => $f])</div>
</div>
@endforeach
@endsection
