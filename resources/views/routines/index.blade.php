@extends('layouts.app', ['title' => __('Custom')])

@section('content')
    <x-page-header :title="__('Custom')" :subtitle="__('Workout buatanmu sendiri')">
        @if ($routines->isNotEmpty())
            <a href="{{ route('custom.create') }}" class="icon-btn text-primary-ink" aria-label="{{ __('Buat workout') }}"><x-icon name="plus" /></a>
        @endif
    </x-page-header>

    @if ($routines->isEmpty())
        <x-empty-state icon="pencil" :title="__('Buat workout custom pertamamu')"
                       :text="__('Susun gerakan favoritmu, atur set, reps, beban, dan waktu istirahat.')">
            <a href="{{ route('custom.create') }}" class="btn-primary w-full">{{ __('Buat workout') }}</a>
        </x-empty-state>
    @else
        <div class="list-group">
            @foreach ($routines as $routine)
                @include('routines._row', ['routine' => $routine])
            @endforeach
        </div>
        <p class="mt-3 flex items-center gap-1 px-1 text-[13px] text-muted">{{ __('Ketuk untuk melihat detail, atau') }} <x-icon name="play" class="size-3.5 text-primary-ink" :duo="true" /> {{ __('untuk langsung mulai.') }}</p>
    @endif
@endsection
