@extends('layouts.app', ['title' => __('Gerakan')])

@section('content')
    <div x-data="exerciseBrowser({ mode: 'browse' })">
        <x-page-header :title="__('Gerakan')" :subtitle="__('Panduan, gambar & riwayat tiap gerakan')">
            <button type="button" class="icon-btn glass" @click="toggleSearch()" :aria-expanded="searchOpen" aria-label="{{ __('Cari') }}">
                <x-icon name="search" x-show="!searchOpen" /><x-icon name="x" x-show="searchOpen" x-cloak />
            </button>
        </x-page-header>

        @include('exercises._toolbar')
        @include('exercises._list')
        @include('exercises._filters')

        <a href="{{ route('exercises.create') }}" aria-label="{{ __('Buat gerakan custom') }}"
           class="grad fixed right-[max(1rem,calc(50%-240px+1rem))] bottom-28 z-30 flex size-14 items-center justify-center rounded-2xl text-white shadow-[var(--app-glow)] transition active:scale-90">
            <x-icon name="plus" class="size-7" />
        </a>
    </div>
@endsection
