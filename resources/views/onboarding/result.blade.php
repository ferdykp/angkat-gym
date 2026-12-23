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
    <div class="px-4 pt-[max(1.5rem,env(safe-area-inset-top))] pb-32">
        <header class="mb-6 px-1">
            <span class="mb-4 flex size-14 items-center justify-center rounded-full bg-done-soft text-done-ink"><x-icon name="sparkle" class="size-7 animate-[trophy_700ms_var(--ease-out)]" :duo="true" /></span>
            <p class="flex items-center gap-1.5 text-sm font-medium text-done-ink"><x-icon name="check" class="size-4" :stroke="2.4" /> {{ __('Plan kamu siap') }}</p>
            <h1 class="mt-2 text-[28px] leading-[34px] font-semibold">{{ $planName }}</h1>
            <p class="mt-1 text-muted">{{ __(':days hari/minggu · :min menit/sesi', ['days' => $profile->days_per_week, 'min' => $profile->session_minutes]) }}</p>
        </header>

        <dl class="card mb-6 grid grid-cols-2 gap-x-4 gap-y-4 p-4">
            @foreach ([['target', __('Tujuan'), $profile->goal->label()], ['dumbbell', __('Peralatan'), $profile->equipment_level->label()], ['bolt', __('Level'), $profile->experience->label()], ['scale', 'BMI', number_format($profile->bmi() ?? 0, 1, ',', '.')]] as [$icon, $label, $value])
                <div class="flex gap-2.5"><x-icon :name="$icon" class="mt-0.5 size-5 shrink-0 text-primary-ink" :duo="true" /><div><dt class="text-[13px] text-muted">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ $value }}</dd></div></div>
            @endforeach
            <div class="col-span-2 flex items-center gap-4 border-t border-line pt-4">
                <x-body-map :values="$focusMap" class="w-28 shrink-0" />
                <div><dt class="text-[13px] text-muted">{{ __('Area fokus') }}</dt>
                    <dd class="font-medium">{{ collect($profile->focus_areas)->map(fn ($g) => \App\Http\Requests\ProfileRequest::focusOptions()[$g] ?? $g)->join(', ') ?: __('Seimbang seluruh tubuh') }}</dd></div>
            </div>
        </dl>

        <h2 class="section-title">{{ __('Proyeksi 1RM 8 minggu') }}</h2>
        <section class="card mb-6 p-4">
            <ul class="mb-3 space-y-1 text-sm">
                @foreach ($projection as $lift => $p)
                    <li class="flex items-center gap-2"><span class="size-2 rounded-full" style="background: {{ ['var(--color-primary)', 'var(--color-done)', 'var(--color-warn)'][$loop->index] }}"></span>
                        <span class="flex-1">{{ $liftNames[$lift] }}@if ($p['estimated'])*@endif</span>
                        <span class="flex items-center gap-1 font-medium tabular-nums">{{ round($p['start'] * $f) }} <x-icon name="arrow-right" class="size-3.5 text-muted" /> {{ round(end($p['series']) * $f) }} {{ $unit }}</span></li>
                @endforeach
            </ul>
            <div class="h-44" x-data="chart(@js([
                'type' => 'line',
                'labels' => $weeks,
                'datasets' => collect($projection)->values()->map(fn ($p, $i) => ['label' => array_values($liftNames)[$i], 'data' => collect($p['series'])->map(fn ($v) => round($v * $f, 1)), 'fill' => false, 'dashedFrom' => 0])->all(),
            ]))"><canvas x-ref="canvas" role="img" aria-label="{{ __('Proyeksi 1RM 8 minggu') }}"></canvas></div>
            @if (collect($projection)->contains('estimated', true))
                <p class="mt-2 text-xs text-muted">* {{ __('Perkiraan dari berat badan; diperbarui otomatis dari latihanmu.') }}</p>
            @endif
        </section>

        <h2 class="section-title">{{ __('Jadwal mingguan') }}</h2>
        <div class="space-y-3">
            @foreach ($routines as $routine)
                <section class="list-group">
                    <div class="flex items-baseline justify-between px-4 py-3"><h3 class="font-semibold">{{ $routine->name }}</h3><span class="text-[13px] text-muted">≈ {{ $routine->estimatedMinutes() }} {{ __('mnt') }}</span></div>
                    @foreach ($routine->items as $item)
                        <div class="flex items-center gap-3 px-4 py-2.5 text-[15px]">
                            <span class="min-w-0 flex-1 truncate">{{ $item->exercise->name }}</span>
                            <span class="shrink-0 text-sm text-muted tabular-nums">{{ $item->summary() }}@if ($item->target_weight_kg) · {{ Units::weight($item->target_weight_kg, $unit) }}@endif</span>
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
    </div>

    <div class="fixed inset-x-0 bottom-0 mx-auto max-w-[480px] border-t border-line bg-surface px-4 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))]">
        <a href="{{ route('training') }}" class="btn-primary w-full">{{ __('Mulai latihan') }}</a>
    </div>
@endsection
