@extends('admin.auth.layout')

@section('content')
<h1>Sign in</h1>
<p class="muted">Admin dashboard</p>
<form method="post" action="{!! url('admin/login') !!}">
  @csrf
  {!! f_text('email', 'Email', old('email'), ['type' => 'email', 'required' => true, 'autocomplete' => 'username', 'autofocus' => true]) !!}
  {!! f_text('password', 'Password', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) !!}
  <button class="btn btn-primary" style="width:100%">Sign in</button>
</form>
<p class="small" style="margin-top:16px"><a href="{!! url('admin/forgot-password') !!}">Forgot your password?</a></p>
@endsection
