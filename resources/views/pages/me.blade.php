@extends('layouts.app', ['title' => __('app.nav.me')])

@section('content')
    <h1 class="text-2xl font-bold">{{ __('app.nav.me') }}</h1>
    <div class="mt-4 rounded-2xl bg-white p-6">
        <p class="font-semibold">{{ auth()->user()->name }}</p>
        <p class="text-sm text-gray-500">{{ auth()->user()->email }}</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button class="w-full rounded-xl border border-gray-200 py-3 font-semibold text-red-600">{{ __('app.logout') }}</button>
        </form>
    </div>
@endsection
