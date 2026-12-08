@extends('admin.layout')

@section('content')
@php use App\Services\Content; @endphp
@php
$links = ['ausfluege', 'safaris', 'spirituelle-reisen', 'touren', 'reiseziele', 'blog', 'bewertungen', 'haeufige-fragen', 'kontakt', 'buchung/status', 'buchen'];
@endphp
<datalist id="menu-links">@foreach ($links as $l)<option value="{!! $l !!}">@endforeach @foreach ($pages as $p)<option value="{{ $p['slug'] }}">{{ $p['title'] }}</option>@endforeach</datalist>
<p class="muted">The <strong>"Ausflüge" dropdown</strong> type lists all categories and their published tours automatically. Other dropdowns are built by placing items inside a top-level item.</p>
@foreach ($menus as $loc => $items)
<div class="card" style="margin-bottom:18px">
  <div class="card-head"><h2>{{ Content::MENU_LOCATIONS[$loc] }}</h2></div>
  <ul class="list">
    @foreach ($items as $m)
      <li x-data="{ edit: false }" style="flex-wrap:wrap">
        <div class="grow"><strong>{{ $m['label'] }}</strong> {!! $m['link_type'] === 'tours_dropdown' ? pill('scheduled', 'auto dropdown') : '' !!}{!! $m['is_visible'] ? '' : ' ' . pill('inactive', 'hidden') !!}<span class="meta" style="display:block">/{{ (string) $m['url'] }} · order {!! (int) $m['sort_order'] !!}</span></div>
        <button type="button" class="icon-btn" @click="edit = !edit">{!! icon('edit', 'icon icon-sm') !!}</button>
        <form method="post" action="{!! url('admin/menus/' . $m['id'] . '/delete') !!}" data-confirm="Delete &quot;{{ $m['label'] }}&quot;{!! $m->children->isNotEmpty() ? ' and its ' . $m->children->count() . ' sub-item(s)' : '' !!}?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form>
        <div x-show="edit" x-cloak style="flex-basis:100%">@include('admin.menus._form', ['m' => $m, 'parents' => $items])</div>
        @if ($m->children->isNotEmpty())
        <ul class="list" style="flex-basis:100%;margin-left:28px">
          @foreach ($m['children'] as $c)
          <li x-data="{ edit: false }" style="flex-wrap:wrap"><div class="grow">↳ {{ $c['label'] }}<span class="meta"> /{{ (string) $c['url'] }}</span>{!! $c['is_visible'] ? '' : ' ' . pill('inactive', 'hidden') !!}</div>
            <button type="button" class="icon-btn" @click="edit = !edit">{!! icon('edit', 'icon icon-sm') !!}</button>
            <form method="post" action="{!! url('admin/menus/' . $c['id'] . '/delete') !!}" data-confirm="Delete &quot;{{ $c['label'] }}&quot;?" data-confirm-label="Delete">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form>
            <div x-show="edit" x-cloak style="flex-basis:100%">@include('admin.menus._form', ['m' => $c, 'parents' => $items])</div></li>
          @endforeach
        </ul>
        @endif
      </li>
    @endforeach
  </ul>
  <details style="margin-top:10px"><summary class="btn btn-light btn-sm">{!! icon('plus', 'icon icon-sm') !!} Add item</summary>@include('admin.menus._form', ['m' => new \App\Models\MenuItem(['link_type' => 'url', 'sort_order' => count($items), 'is_visible' => true, 'new_tab' => false]), 'parents' => $items])</details>
</div>
@endforeach
@endsection
