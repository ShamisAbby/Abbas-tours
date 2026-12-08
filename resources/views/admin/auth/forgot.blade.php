@extends('admin.auth.layout')
@section('title', 'Reset password')

@section('content')
<h1>Reset password</h1>
<p class="muted">Enter your email address and we will send you a link to choose a new password.</p>
<form method="post" action="{!! url('admin/forgot-password') !!}">
  @csrf
  {!! f_text('email', 'Email', '', ['type' => 'email', 'required' => true, 'autofocus' => true]) !!}
  <button class="btn btn-primary" style="width:100%">Send reset link</button>
</form>
<p class="small" style="margin-top:16px"><a href="{!! url('admin/login') !!}">Back to sign in</a></p>
@endsection
