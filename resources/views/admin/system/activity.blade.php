@extends('admin.layout')

@section('content')
<form class="filters" method="get">
  <div class="field field-grow"><label>Search</label><input type="search" name="q" value="{{ request()->query('q') }}" placeholder="Action or description"></div>
  <div class="field"><label>Administrator</label><select name="admin"><option value="">Everyone</option>@foreach ($admins as $a)<option value="{!! (int) $a['id'] !!}"{!! (int) request()->query('admin') === (int) $a['id'] ? ' selected' : '' !!}>{{ $a['name'] }}</option>@endforeach</select></div>
  <div class="field"><label>From</label><input type="date" name="from" value="{{ request()->query('from') }}"></div>
  <div class="field"><label>To</label><input type="date" name="to" value="{{ request()->query('to') }}"></div>
  <div class="field"><button class="btn btn-primary">Filter</button></div>
</form>
<div class="card card-flush">
  @if ($rows->isNotEmpty())
  <table class="table table-stack"><thead><tr><th>Date & time</th><th>Administrator</th><th>Action</th><th>Details</th><th>Record</th></tr></thead><tbody>
  @foreach ($rows as $a)<tr><td data-label="Date" class="nowrap muted">{{ en_date($a['created_at'], true) }}</td><td data-label="Admin">{{ $a['admin_name'] ?? 'System' }}</td><td data-label="Action"><code>{{ $a['action'] }}</code></td><td data-label="Details">{{ $a['description'] }}</td><td data-label="Record" class="small muted">{!! $a['subject_type'] ? e($a['subject_type'] . ($a['subject_id'] ? ' #' . $a['subject_id'] : '')) : '' !!}</td></tr>@endforeach
  </tbody></table>
  {{ $rows->links('admin.partials.pagination') }}
  @else<div class="empty">{!! icon('activity') !!}<p>No activity recorded.</p></div>@endif
</div>
@endsection
