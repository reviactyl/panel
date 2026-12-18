@extends('templates/wrapper', [
    'css' => ['body' => 'bg-gray-950'],
])

@auth
    @section('initial-page')
        @include('templates.partials.initial-page')
    @endsection
@endauth

@section('container')
    <div id="modal-portal"></div>
    <div id="app">@include('templates.partials.boot-indicator')</div>
@endsection
