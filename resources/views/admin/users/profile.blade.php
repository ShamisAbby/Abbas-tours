@extends('admin.layout')

@section('content')
<form method="post" action="{!! url('admin/profile') !!}">
  @csrf
  <div class="split">
    <div>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Profile</h2>
        <div class="form-grid">
          {!! f_text('name', 'Full name', $user['name'], ['required' => true]) !!}
          {!! f_text('email', 'Email', $user['email'], ['type' => 'email', 'required' => true]) !!}
        </div>
        {!! f_image('avatar', 'Profile photo', $user['avatar']) !!}
      </div>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Change password</h2>
        <div class="form-grid">
          {!! f_text('current_password', 'Current password', '', ['type' => 'password', 'autocomplete' => 'current-password']) !!}
          <div></div>
          {!! f_text('new_password', 'New password', '', ['type' => 'password', 'autocomplete' => 'new-password'], 'min. 10 characters') !!}
          {!! f_text('new_password_confirmation', 'Confirm new password', '', ['type' => 'password', 'autocomplete' => 'new-password']) !!}
        </div>
      </div>
    </div>
    <aside>
      <div class="card">
        <h2 class="card-title" style="margin-bottom:12px">Email notifications</h2>
        {!! f_switch('notify_bookings', 'New booking requests', (bool) $user['notify_bookings']) !!}
        {!! f_switch('notify_inquiries', 'New messages & quote requests', (bool) $user['notify_inquiries']) !!}
        {!! f_switch('notify_system', 'System notifications', (bool) $user['notify_system']) !!}
        <p class="muted small">You only receive notifications for areas you have permission to manage.</p>
        <button class="btn btn-primary" style="width:100%">Save profile</button>
      </div>
    </aside>
  </div>
</form>
@endsection
