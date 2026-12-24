@extends('layouts.app', ['title' => __('Recap')])

@php
    use App\Support\Units;
    $label = $year ? $from->format('Y') : $from->translatedFormat('F Y');
    $volume = Units::volume($recap['volume'], $profile->weight_unit);
    $hours = Units::number($recap['minutes'] / 60, 1);
    $stats = [
        [__('Workouts'), (string) $recap['workouts']],
        [__('Hours'), $hours],
        [__('Volume'), $volume],
        [__('Calories'), Units::number($recap['calories']).' kcal'],
        [__('Sets'), Units::number($recap['sets'])],
        [__('Active days'), (string) $recap['days']],
        [__('Records'), (string) $recap['records']],
    ];
    $card = [
        'kicker' => $year ? __('My year in training') : __('My month in training'),
        'title' => $label,
        'stats' => $stats,
        'lines' => array_map(fn ($e) => $e['name'].' · '.$e['sets'].' '.__('sets'), $recap['top_exercises']),
        'filename' => 'angkat-'.($year ? $from->format('Y') : $from->format('Y-m')).'.png',
    ];
@endphp

@section('content')
    <x-page-header :title="__('Recap')" :back="route('report')" />

    <div class="mb-4 flex items-center gap-2">
        <div class="segmented w-44 shrink-0 text-[13px]">
            <a href="{{ route('report.recap', ['period' => $from->format('Y-m')]) }}" @class(['seg h-9', 'seg-on' => ! $year]) @if (! $year) aria-current="page" @endif>{{ __('Month') }}</a>
            <a href="{{ route('report.recap', ['period' => $from->format('Y')]) }}" @class(['seg h-9', 'seg-on' => $year]) @if ($year) aria-current="page" @endif>{{ __('Year') }}</a>
        </div>
        <span class="flex-1"></span>
        <a href="{{ route('report.recap', ['period' => $prev]) }}" class="icon-btn bg-card" aria-label="{{ __('Previous') }}"><x-icon name="chevron-left" class="size-5" /></a>
        @if ($next)
            <a href="{{ route('report.recap', ['period' => $next]) }}" class="icon-btn bg-card" aria-label="{{ __('Next') }}"><x-icon name="chevron-right" class="size-5" /></a>
        @else
            <span class="icon-btn invisible" aria-hidden="true"></span>
        @endif
    </div>

    <div class="lg:grid lg:grid-cols-2 lg:items-start lg:gap-8">
        <div>
            <section class="card-night mb-3 p-6">
                <span class="plate -top-20 -right-20 size-56 text-ember" aria-hidden="true"></span>
                <p class="kicker relative text-ember">{{ $card['kicker'] }}</p>
                <h1 class="display relative mt-2 text-d1">{{ $label }}</h1>
                <p class="relative mt-4 text-white/60">{{ __('Total volume') }}</p>
                <p class="display relative text-d2">{{ $volume }}</p>
            </section>
            <dl class="mb-6 grid grid-cols-2 gap-2 min-[420px]:grid-cols-3">
                @foreach (collect($stats)->forget(2) as [$name, $value]) {{-- volume is in the hero --}}
                    <div class="card p-4"><dt class="kicker text-[11px]">{{ $name }}</dt><dd class="stat mt-2 text-[28px] break-words">{{ $value }}</dd></div>
                @endforeach
                <div class="card p-4"><dt class="kicker text-[11px]">{{ __('Top muscle') }}</dt><dd class="stat mt-2 text-[28px] break-words">{{ $recap['top_muscle'] ? ($muscleLabels[$recap['top_muscle']] ?? $recap['top_muscle']) : '—' }}</dd></div>
            </dl>
        </div>
        <div>
            <h2 class="section-title"><x-icon name="trophy" class="size-4 text-gold" :duo="true" />{{ __('Most trained') }}</h2>
            <ol class="list-group mb-6">
                @forelse ($recap['top_exercises'] as $i => $e)
                    <li class="list-row"><span class="num w-6 text-xl text-muted">{{ $i + 1 }}</span><span class="min-w-0 flex-1 break-words">{{ $e['name'] }}</span><span class="num text-muted">{{ $e['sets'] }} {{ __('sets') }}</span></li>
                @empty
                    <li class="px-4 py-4 text-sm text-muted">{{ __('No workouts in this period.') }}</li>
                @endforelse
            </ol>

            @if ($recap['workouts'])
                <button type="button" x-data="{ busy: false }" class="btn-ember w-full" :disabled="busy" @click="busy = true; shareCard(@js($card)).finally(() => busy = false)">
                    <x-icon name="share" class="size-5" /> {{ __('Share recap') }}
                </button>
            @endif
        </div>
    </div>
@endsection
