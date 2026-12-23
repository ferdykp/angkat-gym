@extends('layouts.app', ['title' => __('Library')])

@section('content')
    <div x-data="exerciseBrowser({ mode: 'browse' })">
        <x-page-header :kicker="__('Library of 897+ exercises')" :title="__('Library')" :avatar="true">
            <a href="{{ route('exercises.create') }}" class="icon-btn bg-card" aria-label="{{ __('Create custom exercise') }}"><x-icon name="plus" class="size-5" :stroke="2.2" /></a>
        </x-page-header>

        @include('exercises._toolbar')
        @include('exercises._list')
        @include('exercises._filters')
    </div>
@endsection
