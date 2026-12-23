@extends('layouts.app', ['title' => __('Gerakan')])

@section('content')
    <div x-data="exerciseBrowser({ mode: 'browse' })">
        <x-page-header :title="__('Gerakan')">
            <button type="button" class="icon-btn" @click="toggleSearch()" :aria-expanded="searchOpen" aria-label="{{ __('Cari') }}">
                <x-icon name="search" x-show="!searchOpen" /><x-icon name="x" x-show="searchOpen" x-cloak />
            </button>
        </x-page-header>

        @include('exercises._toolbar')
        @include('exercises._list')
        @include('exercises._filters')

        <a href="{{ route('exercises.create') }}" aria-label="{{ __('Buat gerakan custom') }}"
           class="fixed right-[max(1rem,calc(50%-240px+1rem))] bottom-24 z-30 flex size-14 items-center justify-center rounded-full bg-primary text-white shadow-[0_10px_25px_-8px_rgba(59,75,216,0.8)] transition active:scale-95">
            <x-icon name="plus" class="size-7" />
        </a>
    </div>
@endsection
