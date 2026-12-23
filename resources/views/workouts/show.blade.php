@extends('layouts.app', ['title' => $workout->name])

@php
    use App\Support\Units;
    $records = $workout->personalRecords;
@endphp

@section('content')
    <div x-data="{ confirmDelete: false }">
        @if ($isNew)
            <header class="mb-6 px-1 pt-4">
                <span class="mb-4 flex size-16 items-center justify-center rounded-full bg-done-soft text-done-ink"><x-icon name="medal" class="size-8 animate-[trophy_800ms_var(--ease-out)]" :duo="true" /></span>
                <p class="flex items-center gap-1.5 text-sm font-medium text-done-ink"><x-icon name="check" class="size-4" :stroke="2.4" /> {{ __('Workout ke-:n selesai.', ['n' => \App\Models\Workout::where('status', 'finished')->where('finished_at', '<=', $workout->finished_at)->count()]) }}</p>
                <h1 class="mt-2 text-[28px] leading-[34px] font-semibold">{{ __('Kerja bagus!') }}</h1>
                <p class="mt-1 text-muted">{{ $workout->name }}</p>
            </header>
        @else
            <x-page-header :title="$workout->name" :subtitle="$workout->finished_at?->translatedFormat('l, j F Y · H:i')" :back="route('report')">
                <button type="button" class="icon-btn text-danger" @click="confirmDelete = true" aria-label="{{ __('Hapus sesi') }}"><x-icon name="trash" class="size-5" /></button>
            </x-page-header>
        @endif

        @php
            $stats = [
                ['clock', __('Durasi'), intdiv($workout->duration_seconds, 60), __('mnt'), $previous ? intdiv($previous->duration_seconds, 60) : null, false],
                ['dumbbell', __('Volume'), $workout->total_volume_kg, null, $previous?->total_volume_kg, true],
                ['layers', __('Set'), $workout->total_sets, null, $previous?->total_sets, false],
            ];
        @endphp
        <dl class="card mb-2 grid grid-cols-3 divide-x divide-line py-4 text-center">
            @foreach ($stats as [$icon, $label, $now, $suffix, $before, $percent])
                <div>
                    <dt class="flex items-center justify-center gap-1 text-[13px] text-muted"><x-icon :name="$icon" class="size-4" /> {{ $label }}</dt>
                    <dd class="stat">{{ $label === __('Volume') ? Units::volume($now) : $now }}@if ($suffix) <span class="text-sm font-normal text-muted">{{ $suffix }}</span>@endif</dd>
                    @if ($before !== null)
                        @php($diff = $now - $before)
                        <dd @class(['mt-0.5 text-xs font-medium tabular-nums', 'text-done-ink' => $diff > 0, 'text-danger' => $diff < 0 && $percent, 'text-muted' => $diff == 0 || ($diff < 0 && ! $percent)])>
                            @if ($diff == 0) =
                            @elseif ($percent && $before > 0) {{ $diff > 0 ? '+' : '−' }}{{ abs(round($diff / $before * 100)) }}%
                            @else {{ $diff > 0 ? '+' : '−' }}{{ abs($diff) }} @endif
                        </dd>
                    @endif
                </div>
            @endforeach
        </dl>
        @if ($previous)
            <p class="mb-6 px-1 text-[13px] text-muted">{{ __('Dibanding sesi sebelumnya (:date)', ['date' => $previous->finished_at->translatedFormat('j M')]) }}</p>
        @else
            <div class="mb-6"></div>
        @endif

        @if ($records->isNotEmpty())
            <h2 class="section-title flex items-center gap-1.5"><x-icon name="trophy" class="size-4 text-warn" :duo="true" /> {{ trans_choice(':count rekor baru|:count rekor baru', $records->count()) }}</h2>
            <ul class="list-group mb-6">
                @foreach ($records as $pr)
                    <li class="flex items-center gap-3 px-4 py-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-warn/15 text-warn"><x-icon name="trophy" class="size-5" :duo="true" /></span>
                        <div class="min-w-0 flex-1"><p class="truncate font-medium">{{ $pr->exercise->name }}</p><p class="text-[13px] text-muted">{{ $pr->type->label() }}</p></div>
                        <p class="shrink-0 font-semibold tabular-nums">
                            @if ($pr->type->value === 'max_reps') {{ (int) $pr->value }} reps
                            @elseif ($pr->type->value === 'set_volume') {{ Units::volume($pr->value) }}
                            @else {{ Units::weight($pr->value) }} @endif
                        </p>
                    </li>
                @endforeach
            </ul>
        @endif

        <h2 class="section-title">{{ __('Gerakan') }}</h2>
        <div class="space-y-3">
            @foreach ($exercises as $sets)
                @php($exercise = $sets->first()->exercise)
                <a href="{{ route('exercises.show', $exercise) }}?tab=history" class="list-group block">
                    <p class="flex items-center justify-between px-4 py-3 font-medium">{{ $exercise->name }}<x-icon name="chevron-right" class="size-4 text-muted" /></p>
                    @foreach ($sets as $i => $set)
                        <div class="flex justify-between px-4 py-2 text-sm tabular-nums">
                            <span class="text-muted">{{ $set->set_type->value === 'normal' ? __('Set :n', ['n' => $i + 1]) : $set->set_type->label() }}</span>
                            <span class="font-medium">
                                @if ($exercise->tracking_type->value === 'duration') {{ $set->duration_seconds }} {{ __('dtk') }}
                                @else {{ $set->weight_kg ? Units::weight($set->weight_kg).' × ' : '' }}{{ $set->reps }} @endif
                            </span>
                        </div>
                    @endforeach
                </a>
            @endforeach
        </div>

        @if ($isNew)
            <a href="{{ route('training') }}" class="btn-primary mt-6 w-full">{{ __('Selesai') }}</a>
        @endif

        <x-sheet show="confirmDelete" :title="__('Hapus sesi ini?')">
            <p class="text-muted">{{ __('Sesi dihapus dari riwayat dan rekor dihitung ulang.') }}</p>
            <form method="POST" action="{{ route('workouts.destroy', $workout->client_uuid) }}" class="mt-5 flex gap-2">
                @csrf @method('DELETE')
                <button type="button" class="btn-ghost flex-1" @click="confirmDelete = false">{{ __('Batal') }}</button>
                <button class="btn-danger flex-1">{{ __('Hapus') }}</button>
            </form>
        </x-sheet>
    </div>
@endsection
