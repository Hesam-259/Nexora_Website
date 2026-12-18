@extends('layouts.public')

@section('content')
    @include('partials.render-sections', ['sections' => $page->sections])
@endsection
