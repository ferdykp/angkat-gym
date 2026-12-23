@extends('layouts.focus', ['title' => $planName, 'padded' => false])

@php
    use App\Support\Units;
    $focusMap = collect(\Database\Seeders\MuscleSeeder::MUSCLES)->filter(fn ($m) => in_array('full', $profile->focus_areas ?? []) || in_array($m[3], $profile->focus_areas ?? []))->map(fn () => 1)->all();
    $unit = $profile->weight_unit;
    $f = $unit === 'lbs' ? Units::LBS_PER_KG : 1;
    $weeks = collect(range(0, 8))->map(fn ($w) => $w === 0 ? __('Kini') : __('Mg :n', ['n' => $w]));
    $liftNames = ['bench' => __('Bench press'), 'squat' => __('Squat'), 'deadlift' => __('Deadlift')];
@endphp

@section('content')
    <section class="bg-gradient-to-br from-primary to-[#6B78F0] px-6 pt-12 pb-20 text-white">
        <p class="text-sm font-semibold tracking-widest uppercase opacity-80">{{ __('Plan kamu siap') }}</p>
        <h1 class="mt-2 text-3xl leading-tight font-bold">{{ $planName }}</h1>
        <p class="mt-2 text-white/80">{{ __(':days hari/minggu · :min menit/sesi', ['days' => $profile->days_per_week, 'min' => $profile->session_minutes]) }}</p>
    </section>

    <div class="-mt-12 space-y-4 px-4 pb-32">
        <section class="card grid grid-cols-2 gap-4 p-4">
            <div><p class="text-xs text-muted">{{ __('Tujuan') }}</p><p class="font-semibold">{{ $profile->goal->label() }}</p></div>
            <div><p class="text-xs text-muted">{{ __('Peralatan') }}</p><p class="font-semibold">{{ $profile->equipment_level->label() }}</p></div>
            <div><p class="text-xs text-muted">{{ __('Level') }}</p><p class="font-semibold">{{ $profile->experience->label() }}</p></div>
            <div><p class="text-xs text-muted">BMI</p><p class="font-semibold">{{ number_format($profile->bmi() ?? 0, 1, ',', '.') }}</p></div>
        </section>

        <section class="card flex items-center gap-4 p-4">
            <x-body-map :values="$focusMap" class="w-36 shrink-0" />
            <div>
                <p class="text-xs text-muted">{{ __('Area fokus') }}</p>
                <p class="font-semibold">{{ collect($profile->focus_areas)->map(fn ($g) => \App\Http\Requests\ProfileRequest::focusOptions()[$g] ?? $g)->join(', ') ?: __('Seimbang seluruh tubuh') }}</p>
            </div>
        </section>

        <section class="card p-4">
            <h2 class="section-title">{{ __('Proyeksi 1RM 8 minggu') }}</h2>
            <div class="mb-3 flex flex-wrap gap-3 text-xs">
                @foreach ($projection as $lift => $p)
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-full" style="background: {{ ['#3B4BD8', '#3E8E41', '#E8912D'][$loop->index] }}"></span>{{ $liftNames[$lift] }}
                        <b>{{ round($p['start'] * $f) }} → {{ round(end($p['series']) * $f) }} {{ $unit }}</b>@if ($p['estimated'])*@endif</span>
                @endforeach
            </div>
            <div class="h-48" x-data="chart(@js([
                'type' => 'line',
                'labels' => $weeks,
                'datasets' => collect($projection)->values()->map(fn ($p, $i) => ['label' => array_values($liftNames)[$i], 'data' => collect($p['series'])->map(fn ($v) => round($v * $f, 1)), 'fill' => false, 'dashedFrom' => 0])->all(),
            ]))"><canvas x-ref="canvas"></canvas></div>
            @if (collect($projection)->contains('estimated', true))
                <p class="mt-2 text-xs text-muted">* {{ __('Perkiraan dari berat badan; diperbarui otomatis dari latihanmu.') }}</p>
            @endif
        </section>

        <section>
            <h2 class="section-title">{{ __('Jadwal mingguan') }}</h2>
            <div class="space-y-2">
                @foreach ($routines as $routine)
                    <div class="card p-4">
                        <div class="mb-2 flex items-center justify-between"><h3 class="font-bold">{{ $routine->name }}</h3><span class="text-xs text-muted">≈ {{ $routine->estimatedMinutes() }} {{ __('mnt') }}</span></div>
                        <ul class="space-y-1 text-sm">
                            @foreach ($routine->items as $item)
                                <li class="flex gap-3"><span class="w-14 shrink-0 font-semibold text-primary">{{ $item->summary() }}</span><span class="truncate">{{ $item->exercise->name }}</span>
                                    @if ($item->target_weight_kg)<span class="ml-auto shrink-0 text-muted">{{ Units::weight($item->target_weight_kg, $unit) }}</span>@endif</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <div class="fixed inset-x-0 bottom-0 mx-auto max-w-[480px] bg-gradient-to-t from-surface via-surface to-transparent px-5 pt-8 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
        <a href="{{ route('training') }}" class="btn-primary w-full py-4">{{ __('MULAI SEKARANG') }}</a>
    </div>
@endsection
