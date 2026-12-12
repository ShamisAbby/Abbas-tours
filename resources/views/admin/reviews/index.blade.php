@extends('admin.layout')

@section('actions')
<button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('add-review').toggleAttribute('open')">{!! icon('plus', 'icon icon-sm') !!} Add review</button>
@endsection

@section('content')
@php
$tourOpts = ['' => 'General (no tour)'] + $tours->pluck('title', 'id')->all();
@endphp
<nav class="tabs">
  @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l)<a href="{!! url('admin/reviews?status=' . $k) !!}" class="{!! $status === $k ? 'is-active' : '' !!}">{!! $l !!} @if ($k !== 'all')<span class="count">{!! (int) ($counts[$k] ?? 0) !!}</span>@endif</a>@endforeach
</nav>
<details id="add-review" class="card new-cat">
  <summary><span class="nc-plus">{!! icon('plus', 'icon icon-sm') !!}</span><span class="nc-text"><strong>Add a review</strong><small>Received from a real customer</small></span><span class="nc-chev">{!! icon('chevron-down', 'icon icon-sm') !!}</span></summary>
  <div class="nc-body">
  <p class="muted small">Only add genuine customer feedback (for example received by email). New reviews start as pending.</p>
  <form method="post" action="{!! url('admin/reviews') !!}" class="form-grid">
    @csrf
    {!! f_text('name', 'Customer name', '', ['required' => true]) !!}
    {!! f_text('country', 'Country') !!}
    {!! f_select('rating', 'Rating', [5 => '★★★★★ 5', 4 => '★★★★ 4', 3 => '★★★ 3', 2 => '★★ 2', 1 => '★ 1'], 5) !!}
    {!! f_select('tour_id', 'Tour', $tourOpts, '') !!}
    <div class="full">{!! f_text('title', 'Title') !!}</div>
    <div class="full">{!! f_textarea('body', 'Review text', '', 4) !!}</div>
    {!! f_text('travel_month', 'Travel month', '', ['placeholder' => 'e.g. März 2026']) !!}
    <div class="form-actions full"><button class="btn btn-primary">Add review</button></div>
  </form>
  </div>
</details>
@if ($rows->isNotEmpty())
<div class="grid">
  @foreach ($rows as $rv)
  <div class="card" x-data="{ edit: false }">
    <div class="card-head">
      <div><strong>{{ $rv['name'] }}</strong> <span class="muted small">{{ $rv['country'] ?: '' }}{!! $rv['email'] ? ' · ' . e($rv['email']) : '' !!} · {{ en_date($rv['created_at']) }}</span></div>
      <div class="btn-row">{!! pill($rv['status']) !!}</div>
    </div>
    <p class="mb-0" style="color:var(--brand);letter-spacing:2px">{!! str_repeat('★', (int) $rv['rating']) !!}<span style="color:#ddd">{!! str_repeat('★', 5 - (int) $rv['rating']) !!}</span> <span class="muted small" style="letter-spacing:0">{{ $rv['tour_title'] ? '· ' . $rv['tour_title'] : '· General' }}</span></p>
    @if ($rv['title'])<h3 style="font-size:1rem;margin:8px 0 4px">{{ $rv['title'] }}</h3>@endif
    <p style="white-space:pre-wrap">{{ $rv['body'] }}</p>
    <div class="btn-row">
      @if ($rv['status'] !== 'approved')<form method="post" action="{!! url('admin/reviews/' . $rv['id'] . '/status') !!}">@csrf<input type="hidden" name="status" value="approved"><button class="btn btn-success btn-sm">{!! icon('check', 'icon icon-sm') !!} Approve & publish</button></form>@endif
      @if ($rv['status'] !== 'rejected')<form method="post" action="{!! url('admin/reviews/' . $rv['id'] . '/status') !!}" data-confirm="Reject this review? It will not appear on the website." data-confirm-label="Reject">@csrf<input type="hidden" name="status" value="rejected"><button class="btn btn-light btn-sm">Reject</button></form>@endif
      <button type="button" class="btn btn-ghost btn-sm" @click="edit = !edit">{!! icon('edit', 'icon icon-sm') !!} Edit</button>
      <form method="post" action="{!! url('admin/reviews/' . $rv['id'] . '/delete') !!}" data-confirm="Permanently delete this review?" data-confirm-label="Delete">@csrf<button class="btn btn-ghost btn-sm" style="color:var(--bad)">{!! icon('trash', 'icon icon-sm') !!} Delete</button></form>
    </div>
    <form method="post" action="{!! url('admin/reviews/' . $rv['id']) !!}" class="form-grid" x-show="edit" x-cloak style="margin-top:14px">
      @csrf
      {!! f_text('name', 'Customer name', $rv['name']) !!}
      {!! f_text('country', 'Country', $rv['country']) !!}
      {!! f_select('rating', 'Rating', [5 => '5', 4 => '4', 3 => '3', 2 => '2', 1 => '1'], $rv['rating']) !!}
      {!! f_select('tour_id', 'Tour', $tourOpts, (string) $rv['tour_id']) !!}
      <div class="full">{!! f_text('title', 'Title', $rv['title']) !!}</div>
      <div class="full">{!! f_textarea('body', 'Text', $rv['body'], 4) !!}</div>
      {!! f_text('travel_month', 'Travel month', $rv['travel_month']) !!}
      <div class="form-actions full"><button class="btn btn-primary btn-sm">Save changes</button></div>
    </form>
  </div>
  @endforeach
</div>
{{ $rows->links('admin.partials.pagination') }}
@else<div class="card empty">{!! icon('star') !!}<p>No reviews in this list.</p></div>@endif
@endsection
