@extends('layouts.app', ['title' => __('Gerakan')])

@section('content')
    <div x-data="exerciseBrowser({ mode: 'browse' })">
        <x-page-header :title="__('Gerakan')">
            <a href="{{ route('exercises.create') }}" class="icon-btn text-primary-ink" aria-label="{{ __('Buat gerakan custom') }}"><x-icon name="plus" /></a>
        </x-page-header>

        @include('exercises._toolbar')
        @include('exercises._list')
        @include('exercises._filters')
    </div>
@endsection
