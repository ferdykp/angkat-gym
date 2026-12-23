@extends('layouts.focus', ['title' => $planName, 'padded' => false])

@php
    use App\Support\Units;
    $focusMap = collect(\Database\Seeders\MuscleSeeder::MUSCLES)->filter(fn ($m) => in_array('full', $profile->focus_areas ?? []) || in_array($m[3], $profile->focus_areas ?? []))->map(fn () => 1)->all();
    $unit = $profile->weight_unit;
    $f = $unit === 'lbs' ? Units::LBS_PER_KG : 1;
    $weeks = collect(range(0, 8))->map(fn ($w) => $w === 0 ? __('Now') : __('Wk :n', ['n' => $w]));
    $liftNames = ['bench' => __('Bench press'), 'squat' => __('Squat'), 'deadlift' => __('Deadlift')];
@endphp

@section('content')
    <div class="px-5 pt-[max(1.5rem,env(safe-area-inset-top))] pb-32">
        <section data-bleed class="card-ember -mx-5 -mt-[max(1.5rem,env(safe-area-inset-top))] mb-5 rounded-t-none rounded-b-[40px] md:mx-0 md:mt-6 md:rounded-[36px] px-6 pt-[max(2.5rem,env(safe-area-inset-top))] pb-8">
            <span class="plate -top-16 -right-16 size-64 text-on-ember" aria-hidden="true"></span>
            <span class="relative flex size-16 items-center justify-center rounded-full bg-night text-ember"><x-icon name="sparkle" class="size-8 animate-[trophy_700ms_var(--ease-out)]" :duo="true" /></span>
            <p class="kicker relative mt-6 text-on-ember/60">{{ __('Your program is ready') }}</p>
            <h1 class="display relative mt-2 text-d1">{{ $planName }}</h1>
            <div class="relative mt-5 flex gap-6">
                <p><span class="num block text-[34px] leading-none">{{ $profile->days_per_week }}×</span><span class="text-[13px] font-medium text-on-ember/60">{{ __('per week') }}</span></p>
                <p><span class="num block text-[34px] leading-none">{{ $profile->session_minutes }}'</span><span class="text-[13px] font-medium text-on-ember/60">{{ __('per session') }}</span></p>
                <p><span class="num block text-[34px] leading-none">{{ Units::number($profile->bmi() ?? 0, 1) }}</span><span class="text-[13px] font-medium text-on-ember/60">BMI</span></p>
            </div>
        </section>

        <dl class="mb-8 grid grid-cols-2 gap-3">
            @foreach ([['target', __('Goal'), $profile->goal->label()], ['dumbbell', __('Equipment'), $profile->equipment_level->label()], ['bolt', __('Level'), $profile->experience->label()], ['scale', __('Target weight'), Units::weight($profile->target_weight_kg ?? $profile->weight_kg, $unit)]] as [$icon, $label, $value])
                <div class="card p-4"><dt class="kicker flex items-center gap-1.5 text-[11px]"><x-icon :name="$icon" class="size-4" />{{ $label }}</dt><dd class="display mt-2 text-[24px]">{{ $value }}</dd></div>
            @endforeach
            <div class="card-night map-night col-span-2 flex items-center gap-5 p-4">
                <x-body-map :values="$focusMap" class="w-32 shrink-0" />
                <div><dt class="kicker text-[11px] text-white/60">{{ __('Focus areas') }}</dt>
                    <dd class="display mt-1 text-[24px]">{{ collect($profile->focus_areas)->map(fn ($g) => \App\Http\Requests\ProfileRequest::focusOptions()[$g] ?? $g)->join(', ') ?: __('Balanced full body') }}</dd></div>
            </div>
        </dl>

        <h2 class="section-title">{{ __('8-week 1RM projection') }}</h2>
        <section class="card mb-8 p-5">
            <ul class="mb-3 space-y-1 text-sm">
                @foreach ($projection as $lift => $p)
                    <li class="flex items-center gap-2"><span class="size-2 rounded-full" style="background: {{ ['var(--map-on)', 'var(--app-gold)', 'var(--app-muted)'][$loop->index] }}"></span>
                        <span class="flex-1">{{ $liftNames[$lift] }}@if ($p['estimated'])*@endif</span>
                        <span class="flex items-center gap-1 font-medium tabular-nums">{{ round($p['start'] * $f) }} <x-icon name="arrow-right" class="size-3.5 text-muted" /> {{ round(end($p['series']) * $f) }} {{ $unit }}</span></li>
                @endforeach
            </ul>
            <div class="h-44" x-data="chart(@js([
                'type' => 'line',
                'labels' => $weeks,
                'datasets' => collect($projection)->values()->map(fn ($p, $i) => ['label' => array_values($liftNames)[$i], 'data' => collect($p['series'])->map(fn ($v) => round($v * $f, 1)), 'fill' => false, 'dashedFrom' => 0])->all(),
            ]))"><canvas x-ref="canvas" role="img" aria-label="{{ __('8-week 1RM projection') }}"></canvas></div>
            @if (collect($projection)->contains('estimated', true))
                <p class="mt-2 text-xs text-muted">* {{ __('Estimated from body weight; updated automatically from your training.') }}</p>
            @endif
        </section>

        <h2 class="section-title">{{ __('Weekly schedule') }}</h2>
        <div class="space-y-3">
            @foreach ($routines as $routine)
                <section class="list-group">
                    <div class="flex items-center gap-3 px-4 py-4">
                        <span class="display text-d2 text-transparent [-webkit-text-stroke:1.5px_var(--app-ink)]">{{ str_pad(($routine->day_index ?? 0) + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="display min-w-0 flex-1 text-[26px] break-words">{{ \Illuminate\Support\Str::after($routine->name, '· ') }}</h3>
                        <span class="num text-[15px] text-muted">±{{ $routine->estimatedMinutes() }}'</span>
                    </div>
                    @foreach ($routine->items as $item)
                        <div class="flex items-center gap-3 px-4 py-2.5 text-[15px]">
                            <span class="block min-w-0 flex-1 break-words">{{ $item->exercise->name }}</span>
                            <span class="num shrink-0 text-[15px] text-muted">{{ $item->summary() }}@if ($item->target_weight_kg) · {{ Units::weight($item->target_weight_kg, $unit) }}@endif</span>
                        </div>
                    @endforeach
                </section>
            @endforeach
        </div>
    </div>

    <div class="focus-col fixed inset-x-0 bottom-0 bg-gradient-to-t from-surface via-surface to-transparent px-4 pt-8 pb-[max(1rem,env(safe-area-inset-bottom))]">
        <a href="{{ route('training') }}" class="btn-ember w-full">{{ __('Start training') }} <x-icon name="arrow-right" class="size-5" :stroke="2.4" /></a>
    </div>
@endsection
