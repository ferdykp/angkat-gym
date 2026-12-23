@extends('layouts.app', ['title' => __('Pratinjau import')])

@php($sets = $workouts->sum(fn ($w) => collect($w['exercises'])->sum(fn ($e) => count($e['sets']))))

@section('content')
    <x-page-header :title="__('Pratinjau import')" :subtitle="__('Format: :f', ['f' => ucfirst($format)])" :back="route('me')" />

    <section class="mb-4 grid grid-cols-3 gap-2 text-center">
        <div class="card p-3"><p class="text-xl font-bold">{{ $workouts->count() }}</p><p class="text-xs text-muted">{{ __('Workout') }}</p></div>
        <div class="card p-3"><p class="text-xl font-bold">{{ $sets }}</p><p class="text-xs text-muted">{{ __('Set') }}</p></div>
        <div class="card p-3"><p class="text-xl font-bold">{{ $matched }}</p><p class="text-xs text-muted">{{ __('Gerakan cocok') }}</p></div>
    </section>

    <p class="mb-4 text-sm text-muted">{{ __('Rentang: :from – :to', ['from' => \Illuminate\Support\Carbon::parse($workouts->first()['started_at'])->translatedFormat('j M Y'), 'to' => \Illuminate\Support\Carbon::parse($workouts->last()['started_at'])->translatedFormat('j M Y')]) }}</p>

    @if ($unmatched->isNotEmpty())
        <section class="card mb-4 p-4">
            <h2 class="font-bold">{{ trans_choice(':count gerakan baru akan dibuat sebagai custom|:count gerakan baru akan dibuat sebagai custom', $unmatched->count()) }}</h2>
            <p class="mt-2 text-sm text-muted">{{ $unmatched->take(30)->join(', ') }}@if ($unmatched->count() > 30) … @endif</p>
        </section>
    @endif

    <h2 class="section-title">{{ __('Workout terbaru di file') }}</h2>
    <div class="mb-24 space-y-2">
        @foreach ($workouts->reverse()->take(10) as $w)
            <div class="card p-4">
                <div class="flex justify-between"><p class="font-semibold">{{ $w['title'] }}</p><p class="text-sm text-muted">{{ \Illuminate\Support\Carbon::parse($w['started_at'])->translatedFormat('j M Y') }}</p></div>
                <p class="mt-1 truncate text-sm text-muted">{{ collect($w['exercises'])->map(fn ($e) => count($e['sets']).'× '.$e['name'])->join(' · ') }}</p>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('me.import') }}" class="fixed inset-x-0 bottom-20 z-30 mx-auto max-w-[480px] px-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <button class="btn-primary w-full py-4">{{ __('IMPORT :n WORKOUT', ['n' => $workouts->count()]) }}</button>
    </form>
@endsection
