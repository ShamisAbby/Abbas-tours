@extends('admin.layout')

@section('actions')
<a class="btn btn-primary btn-sm" href="{!! url('admin/users/create') !!}">{!! icon('plus', 'icon icon-sm') !!} Add administrator</a>
@endsection

@section('content')
@php use App\Models\Admin as Auth; @endphp
<div class="card card-flush">
  <table class="table table-stack">
    <thead><tr><th>Name</th><th>Role</th><th>Permissions</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
    <tbody>@foreach ($rows as $u) @php $perms = $u->permissionList(); @endphp
      <tr>
        <td data-label="Name"><strong>{{ $u['name'] }}</strong><span class="sub">{{ $u['email'] }}</span></td>
        <td data-label="Role">{{ $u->role_label }}</td>
        <td data-label="Permissions" class="small">{!! $u['role'] === 'super_admin' ? 'Everything' : e(implode(', ', array_map(fn ($p) => Auth::PERMISSIONS[$p] ?? $p, $perms)) ?: 'None') !!}{!! $u['permissions'] ? ' <span class="muted">(custom)</span>' : '' !!}</td>
        <td data-label="Status">{!! $u['is_active'] ? pill('active', 'Active') : pill('inactive', 'Inactive') !!}</td>
        <td data-label="Last sign-in" class="muted nowrap">{{ en_date($u['last_login_at'], true) }}</td>
        <td class="actions"><a class="icon-btn" href="{!! url('admin/users/' . $u['id'] . '/edit') !!}">{!! icon('edit', 'icon icon-sm') !!}</a>
          @if ($u['role'] !== 'super_admin' && (int) $u['id'] !== (int) admin()['id'])<form method="post" action="{!! url('admin/users/' . $u['id'] . '/delete') !!}" data-confirm="Delete the account of {{ $u['name'] }}? They will no longer be able to sign in." data-confirm-label="Delete account">@csrf<button class="icon-btn is-danger">{!! icon('trash', 'icon icon-sm') !!}</button></form>@endif</td>
      </tr>
    @endforeach</tbody>
  </table>
</div>
@endsection
