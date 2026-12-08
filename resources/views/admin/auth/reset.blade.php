@extends('admin.auth.layout')
@section('title', 'Choose a new password')

@section('content')
<h1>Choose a new password</h1>
<form method="post" action="{!! url('admin/reset-password/' . $token) !!}">
  @csrf
  {!! f_text('password', 'New password', '', ['type' => 'password', 'required' => true, 'minlength' => 10, 'autocomplete' => 'new-password'], 'min. 10 characters') !!}
  {!! f_text('password_confirmation', 'Confirm new password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) !!}
  <button class="btn btn-primary" style="width:100%">Save password</button>
</form>
@endsection
