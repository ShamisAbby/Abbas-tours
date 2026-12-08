@extends(admin() ? 'admin.layout' : 'admin.auth.layout')
@php $title = 'Error '.$status; @endphp

@section('content')
<div class="card empty">
  {!! icon('alert') !!}
  <h2>{{ (int) $status }} – {{ [403 => 'Access denied', 404 => 'Not found', 419 => 'Session expired', 429 => 'Too many requests', 500 => 'Something went wrong', 503 => 'Service unavailable'][$status] ?? 'Error' }}</h2>
  <p>{{ $status === 500 ? 'An unexpected error occurred. It has been logged.' : ($message ?: '') }}</p>
  <a class="btn btn-primary" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
</div>
@endsection
