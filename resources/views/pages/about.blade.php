@extends('layouts.site')

@section('content')
    @foreach ($sections as $section)
        @include('sections.'.$section->type, ['section' => $section])
    @endforeach
@endsection