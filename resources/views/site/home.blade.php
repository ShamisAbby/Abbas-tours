@extends('site.layout')

@section('content')
@foreach ($sections as $s)
  @includeIf('site.sections.'.$s->section_key, ['s' => $s])
@endforeach
@endsection
