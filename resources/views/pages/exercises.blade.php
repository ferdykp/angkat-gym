@extends('layouts.app', ['title' => __('app.nav.exercises')])

@section('content')
    <h1 class="text-2xl font-bold">{{ __('app.nav.exercises') }}</h1>
    <div class="mt-4 rounded-2xl bg-white p-6 text-center text-gray-500">{{ __('app.empty') }}</div>
@endsection
