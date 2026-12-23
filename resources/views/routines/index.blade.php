@extends('layouts.app', ['title' => __('Custom')])

@section('content')
    <x-page-header :title="__('Custom')" :subtitle="__('Workout buatanmu sendiri')">
        @if ($routines->isNotEmpty())
            <a href="{{ route('custom.create') }}" class="icon-btn bg-primary text-white hover:bg-primary-dark" aria-label="{{ __('Buat workout') }}"><x-icon name="plus" /></a>
        @endif
    </x-page-header>

    @if ($routines->isEmpty())
        <x-empty-state icon="pencil" :title="__('Buat workout custom pertamamu')"
                       :text="__('Susun gerakan favoritmu, atur set, reps, beban, dan waktu istirahat.')">
            <a href="{{ route('custom.create') }}" class="btn-primary w-full">{{ __('MULAI') }}</a>
        </x-empty-state>
    @else
        <div class="space-y-3">
            @foreach ($routines as $routine)
                @include('routines._card', ['routine' => $routine])
            @endforeach
        </div>
    @endif
@endsection
