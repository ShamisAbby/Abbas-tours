@extends('admin.layout')

@section('content')
@php use App\Models\Admin as Auth; @endphp
@php
$custom = json_list($u['permissions']);
$isSuper = $u['role'] === 'super_admin';
$roleDefaults = Auth::ROLE_DEFAULTS;
@endphp
<form class="card" method="post" action="{!! url($u['id'] ? 'admin/users/' . $u['id'] : 'admin/users') !!}" style="max-width:760px" x-data="{ role: '{{ (string) fv('role', $u['role']) }}', custom: {!! $custom ? 'true' : 'false' !!}, defaults: {{ json_encode($roleDefaults) }} }">
  @csrf
  <div class="form-grid">
    {!! f_text('name', 'Full name', $u['name'], ['required' => true]) !!}
    {!! f_text('email', 'Email (sign-in)', $u['email'], ['type' => 'email', 'required' => true]) !!}
    {!! f_text('password', $u['id'] ? 'New password' : 'Password', '', ['type' => 'password', 'autocomplete' => 'new-password'], $u['id'] ? 'leave empty to keep' : 'min. 10 characters') !!}
    @if ($isSuper)<div class="field"><span class="label">Role</span><p class="mb-0"><strong>Super Admin</strong> <span class="muted small">(full access, cannot be changed)</span></p><input type="hidden" name="role" value="super_admin"></div>
    @else{!! f_select('role', 'Role', ['admin' => 'Administrator', 'editor' => 'Editor'], $u['role'], null, ['x-model' => 'role']) !!}@endif
  </div>
  @if (!$isSuper)
  <h3 class="section-title">Permissions</h3>
  <label class="check"><input type="checkbox" name="custom_permissions" value="1" x-model="custom"> Set individual permissions instead of the role defaults</label>
  <div class="grid grid-2" style="gap:4px 16px">
    @foreach (Auth::PERMISSIONS as $key => $label)
    <label class="check"><input type="checkbox" name="permissions[]" value="{!! $key !!}" :disabled="!custom" {!! in_array($key, $custom, true) ? 'checked' : '' !!} x-bind:checked="custom ? $el.checked : (defaults[role] || []).includes('{!! $key !!}')"> {{ $label }}</label>
    @endforeach
  </div>
  <p class="muted small">Settings, administrators, activity log and system tools are always reserved for the Super Admin.</p>
  {!! f_switch('is_active', 'Account active (can sign in)', (bool) $u['is_active']) !!}
  @endif
  <div class="form-actions"><button class="btn btn-primary">Save administrator</button></div>
</form>
@endsection
