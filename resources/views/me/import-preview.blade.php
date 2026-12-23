@extends('layouts.app', ['title' => __('Pratinjau import')])

@php($sets = $workouts->sum(fn ($w) => collect($w['exercises'])->sum(fn ($e) => count($e['sets']))))

@section('content')
    <x-page-header :title="__('Pratinjau import')" :subtitle="__('Format: :f', ['f' => ucfirst($format)])" :back="route('me')" />

    <dl class="card mb-2 grid grid-cols-3 divide-x divide-line py-4 text-center">
        <div><dt class="text-[13px] text-muted">{{ __('Workout') }}</dt><dd class="stat">{{ $workouts->count() }}</dd></div>
        <div><dt class="text-[13px] text-muted">{{ __('Set') }}</dt><dd class="stat">{{ $sets }}</dd></div>
        <div><dt class="text-[13px] text-muted">{{ __('Gerakan cocok') }}</dt><dd class="stat">{{ $matched }}</dd></div>
    </dl>
    <p class="mb-6 px-1 text-[13px] text-muted">{{ __('Rentang: :from – :to', ['from' => \Illuminate\Support\Carbon::parse($workouts->first()['started_at'])->translatedFormat('j M Y'), 'to' => \Illuminate\Support\Carbon::parse($workouts->last()['started_at'])->translatedFormat('j M Y')]) }}</p>

    @if ($unmatched->isNotEmpty())
        <h2 class="section-title">{{ trans_choice(':count gerakan baru akan dibuat sebagai custom|:count gerakan baru akan dibuat sebagai custom', $unmatched->count()) }}</h2>
        <p class="card mb-6 p-4 text-sm text-muted">{{ $unmatched->take(30)->join(', ') }}@if ($unmatched->count() > 30) … @endif</p>
    @endif

    <h2 class="section-title">{{ __('Workout terbaru di file') }}</h2>
    <div class="list-group mb-28">
        @foreach ($workouts->reverse()->take(10) as $w)
            <div class="px-4 py-3">
                <div class="flex justify-between gap-3"><p class="truncate font-medium">{{ $w['title'] }}</p><p class="shrink-0 text-[13px] text-muted">{{ \Illuminate\Support\Carbon::parse($w['started_at'])->translatedFormat('j M Y') }}</p></div>
                <p class="mt-0.5 truncate text-[13px] text-muted">{{ collect($w['exercises'])->map(fn ($e) => count($e['sets']).'× '.$e['name'])->join(' · ') }}</p>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('me.import') }}" class="fixed inset-x-0 bottom-[calc(3.5rem+env(safe-area-inset-bottom))] z-30 mx-auto max-w-[480px] border-t border-line bg-surface px-4 py-3">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <button class="btn-primary w-full">{{ __('Import :n workout', ['n' => $workouts->count()]) }}</button>
    </form>
@endsection
