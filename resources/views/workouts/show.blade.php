@extends('layouts.app', ['title' => $workout->name])

@php
    use App\Support\Units;
    $records = $workout->personalRecords;
@endphp

@section('content')
    <div x-data="{ confirmDelete: false }">
        @if ($isNew)
            <section class="mesh relative -mx-4 -mt-4 mb-5 overflow-hidden rounded-b-[32px] px-6 pt-[max(2.5rem,env(safe-area-inset-top))] pb-9 text-center text-white">
                <div class="pointer-events-none absolute inset-0 opacity-30" style="background-image: radial-gradient(circle at 20% 30%, #fff 2px, transparent 3px), radial-gradient(circle at 70% 20%, #fff 1.5px, transparent 3px), radial-gradient(circle at 85% 70%, #fff 2px, transparent 3px), radial-gradient(circle at 30% 80%, #fff 1.5px, transparent 3px); background-size: 120px 120px;"></div>
                <div class="relative mx-auto flex size-20 items-center justify-center rounded-[26px] bg-white/12 ring-1 ring-white/20 backdrop-blur"><x-icon name="trophy" class="size-10 text-[#FFD66B]" /></div>
                <h1 class="relative mt-4 text-3xl font-bold">{{ __('Kerja bagus!') }}</h1>
                <p class="relative mt-1 text-white/80">{{ __('Workout ke-:n selesai.', ['n' => \App\Models\Workout::where('status', 'finished')->where('finished_at', '<=', $workout->finished_at)->count()]) }}</p>
            </section>
        @else
            <x-page-header :title="$workout->name" :subtitle="$workout->finished_at?->translatedFormat('l, j F Y · H:i')" :back="route('report')">
                <button type="button" class="icon-btn text-danger" @click="confirmDelete = true" aria-label="{{ __('Hapus sesi') }}"><x-icon name="trash" class="size-5" /></button>
            </x-page-header>
        @endif

        <section class="mb-4 grid grid-cols-3 gap-2 text-center">
            <div class="card p-3"><x-icon name="clock" class="mx-auto size-5 text-primary" /><p class="mt-1 text-lg font-bold">{{ intdiv($workout->duration_seconds, 60) }} {{ __('mnt') }}</p><p class="text-xs text-muted">{{ __('Durasi') }}</p></div>
            <div class="card p-3"><x-icon name="dumbbell" class="mx-auto size-5 text-primary" /><p class="mt-1 text-lg font-bold">{{ Units::volume($workout->total_volume_kg) }}</p><p class="text-xs text-muted">{{ __('Volume') }}</p></div>
            <div class="card p-3"><x-icon name="check" class="mx-auto size-5 text-primary" /><p class="mt-1 text-lg font-bold">{{ $workout->total_sets }}</p><p class="text-xs text-muted">{{ __('Set') }}</p></div>
        </section>

        @if ($previous)
            @php
                $deltas = [
                    [__('Volume'), $workout->total_volume_kg, $previous->total_volume_kg, true],
                    [__('Set'), $workout->total_sets, $previous->total_sets, false],
                    [__('Durasi'), intdiv($workout->duration_seconds, 60), intdiv($previous->duration_seconds, 60), false],
                ];
            @endphp
            <section class="card mb-4 p-4">
                <h2 class="mb-3 flex items-center gap-2 text-sm font-semibold text-muted"><x-icon name="trending-up" class="size-4" /> {{ __('Dibanding sesi sebelumnya (:date)', ['date' => $previous->finished_at->translatedFormat('j M')]) }}</h2>
                <div class="grid grid-cols-3 gap-2 text-center">
                    @foreach ($deltas as [$label, $now, $before, $percent])
                        @php($diff = $now - $before)
                        <div class="rounded-xl bg-field p-2.5">
                            <p class="text-xs text-muted">{{ $label }}</p>
                            <p @class(['font-bold tabular-nums', 'text-done' => $diff > 0, 'text-danger' => $diff < 0 && $label === __('Volume')])>
                                @if ($diff == 0) =
                                @elseif ($percent && $before > 0) {{ $diff > 0 ? '+' : '−' }}{{ abs(round($diff / $before * 100)) }}%
                                @else {{ $diff > 0 ? '+' : '−' }}{{ abs($diff) }}{{ $label === __('Durasi') ? ' '.__('mnt') : '' }} @endif
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($records->isNotEmpty())
            <section class="card mb-4 overflow-hidden">
                <h2 class="flex items-center gap-2 bg-warn/10 px-4 py-3 font-bold text-warn"><x-icon name="trophy" class="size-5" /> {{ trans_choice(':count rekor baru|:count rekor baru', $records->count()) }}</h2>
                <ul class="divide-y divide-line">
                    @foreach ($records as $pr)
                        <li class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="min-w-0"><p class="truncate font-semibold">{{ $pr->exercise->name }}</p><p class="text-sm text-muted">{{ $pr->type->label() }}</p></div>
                            <p class="shrink-0 font-bold text-ink tabular-nums">
                                @if ($pr->type->value === 'max_reps') {{ (int) $pr->value }} reps
                                @elseif ($pr->type->value === 'set_volume') {{ Units::volume($pr->value) }}
                                @else {{ Units::weight($pr->value) }} @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <h2 class="section-title">{{ __('Gerakan') }}</h2>
        <div class="space-y-2">
            @foreach ($exercises as $sets)
                @php($exercise = $sets->first()->exercise)
                <a href="{{ route('exercises.show', $exercise) }}?tab=history" class="card block p-4">
                    <p class="mb-2 font-semibold">{{ $exercise->name }}</p>
                    <div class="space-y-1">
                        @foreach ($sets as $i => $set)
                            <div class="flex justify-between text-sm tabular-nums">
                                <span class="text-muted">{{ $set->set_type->value === 'normal' ? __('Set :n', ['n' => $i + 1]) : $set->set_type->label() }}</span>
                                <span class="font-medium">
                                    @if ($exercise->tracking_type->value === 'duration') {{ $set->duration_seconds }} {{ __('dtk') }}
                                    @else {{ $set->weight_kg ? Units::weight($set->weight_kg).' × ' : '' }}{{ $set->reps }} @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>

        @if ($isNew)
            <a href="{{ route('training') }}" class="btn-primary mt-6 w-full">{{ __('SELESAI') }}</a>
        @endif

        <x-sheet show="confirmDelete" :title="__('Hapus sesi ini?')">
            <p class="text-muted">{{ __('Sesi dihapus dari riwayat dan rekor dihitung ulang.') }}</p>
            <form method="POST" action="{{ route('workouts.destroy', $workout->client_uuid) }}" class="mt-5 flex gap-3">
                @csrf @method('DELETE')
                <button type="button" class="btn-ghost flex-1" @click="confirmDelete = false">{{ __('Batal') }}</button>
                <button class="btn-danger flex-1">{{ __('Hapus') }}</button>
            </form>
        </x-sheet>
    </div>
@endsection
