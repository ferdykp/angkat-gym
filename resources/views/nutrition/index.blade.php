@extends('layouts.app', ['title' => __('Nutrition')])

@php
    use App\Support\Units;
    $unit = $profile->weight_unit;
@endphp

@section('content')
    <x-page-header :title="__('Nutrition')" :back="route('me')" />

    @if (! $plan)
        <x-empty-state icon="flame" :title="__('Your daily target needs a few details')" :text="__('Add your gender, year of birth and height to get a calorie and protein target.')">
            <a href="{{ route('me.profile') }}" class="btn-ember w-full">{{ __('Complete profile') }}</a>
        </x-empty-state>
    @else
        @php
            // Macro split by energy: protein & carbs 4 kcal/g, fat 9 kcal/g.
            $macros = [
                ['protein', __('Protein'), $plan['protein'], 4, '#FF5A1F', 'bg-ember'],
                ['carbs', __('Carbs'), $plan['carbs'], 4, '#F5F2EC', 'bg-ink'],
                ['fat', __('Fat'), $plan['fat'], 9, '#F2B705', 'bg-[#F2B705]'],
            ];
            $energyTotal = max(1, array_sum(array_map(fn ($m) => $m[2] * $m[3], $macros)));
            $offset = 0;
            $goalNote = match (true) {
                $plan['adjust'] < 0 => __('Cutting: :n kcal below maintenance', ['n' => Units::number(abs($plan['adjust']))]),
                $plan['adjust'] > 0 => __('Building: :n kcal above maintenance', ['n' => Units::number($plan['adjust'])]),
                default => __('Maintenance: hold your weight'),
            };
            $burnMax = max(1, max(array_column($burned, 'kcal')));
            $burnWeek = array_sum(array_column($burned, 'kcal'));
        @endphp

        <div class="lg:grid lg:grid-cols-2 lg:items-start lg:gap-8">
            <div>
                {{-- Hero: the daily number + macro ring --}}
                <section class="card-night mb-3 p-5">
                    <span class="plate -top-20 -right-20 size-56 text-ember" aria-hidden="true"></span>
                    <div class="relative flex items-center gap-4">
                        <div class="min-w-0 flex-1">
                            <p class="kicker text-ember">{{ __('Daily target') }} · {{ $profile->goal->label() }}</p>
                            <p class="display mt-2 text-d1 leading-none">{{ Units::number($plan['target']) }}</p>
                            <p class="kicker mt-1 text-white/50">kcal / {{ __('day') }}</p>
                            <p class="mt-3 text-sm text-white/70">{{ $goalNote }}</p>
                        </div>
                        <svg viewBox="0 0 100 100" class="size-32 shrink-0 -rotate-90 min-[400px]:size-36" role="img"
                             aria-label="{{ collect($macros)->map(fn ($m) => $m[1].' '.$m[2].' g')->join(', ') }}">
                            <circle cx="50" cy="50" r="40" fill="none" stroke="rgb(255 255 255 / 0.08)" stroke-width="12" />
                            @foreach ($macros as [$key, $label, $grams, $per, $color])
                                @php $share = $grams * $per / $energyTotal * 100; @endphp
                                <circle cx="50" cy="50" r="40" fill="none" stroke="{{ $color }}" stroke-width="12" pathLength="100"
                                        stroke-dasharray="{{ max(0, $share - 1.5) }} {{ 100 - max(0, $share - 1.5) }}" stroke-dashoffset="{{ -$offset }}" />
                                @php $offset += $share; @endphp
                            @endforeach
                        </svg>
                    </div>
                </section>

                {{-- Macros, with a per-meal split --}}
                <section class="card mb-3 p-5" x-data="{ meals: 4 }">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="kicker">{{ __('Macros') }}</h2>
                        <div class="segmented text-[13px]" role="radiogroup" aria-label="{{ __('Meals per day') }}">
                            @foreach ([1, 3, 4, 5] as $n)
                                <button type="button" role="radio" class="seg h-8 px-3" :class="meals === {{ $n }} && 'seg-on'" :aria-checked="meals === {{ $n }}" @click="meals = {{ $n }}">{{ $n === 1 ? __('Day') : $n.'×' }}</button>
                            @endforeach
                        </div>
                    </div>
                    <ul class="space-y-4">
                        @foreach ($macros as [$key, $label, $grams, $per, $color, $bar])
                            <li>
                                <div class="flex items-baseline justify-between gap-3">
                                    <span class="flex items-center gap-2 font-medium"><span class="size-2.5 rounded-full {{ $bar }}" aria-hidden="true"></span>{{ $label }}</span>
                                    <span><span class="stat text-[28px]" x-text="Math.round({{ $grams }} / meals)">{{ $grams }}</span><span class="text-sm text-muted"> g<span x-show="meals > 1"> / {{ __('meal') }}</span></span></span>
                                </div>
                                <div class="mt-2 h-2 overflow-hidden rounded-full bg-field"><div class="h-full rounded-full {{ $bar }}" style="width: {{ round($grams * $per / $energyTotal * 100) }}%"></div></div>
                                <p class="mt-1 text-[13px] text-muted">
                                    {{ round($grams * $per / $energyTotal * 100) }}% {{ __('of calories') }}@if ($key === 'protein') · {{ Units::number($plan['protein'] / $plan['kg'], 1) }} g/kg {{ __('to keep and build muscle') }}@endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <dl class="mb-8 grid grid-cols-2 gap-3">
                    <div class="card p-4">
                        <dt class="kicker flex items-center gap-1 text-[11px]"><x-icon name="droplet" class="size-3.5 text-accent" />{{ __('Water') }}</dt>
                        <dd class="stat mt-2 text-[28px]">{{ Units::number($plan['water_ml'] / 1000, 1) }} L</dd>
                        <dd class="text-[13px] text-muted">{{ __('+0.5 L per hour of training') }}</dd>
                    </div>
                    <div class="card p-4">
                        <dt class="kicker flex items-center gap-1 text-[11px]"><x-icon name="scale" class="size-3.5" />{{ __('Pace') }}</dt>
                        <dd class="stat mt-2 text-[28px]">{{ $plan['weekly_kg'] > 0 ? '+' : ($plan['weekly_kg'] < 0 ? '−' : '') }}{{ Units::weight(abs($plan['weekly_kg']), $unit) }}</dd>
                        <dd class="text-[13px] text-muted">{{ __('per week') }}</dd>
                    </div>
                </dl>
            </div>

            <div>
                {{-- Goal projection --}}
                @if ($profile->target_weight_kg)
                    <h2 class="section-title"><x-icon name="target" class="size-4" />{{ __('Goal weight') }}</h2>
                    <section class="card mb-8 p-5">
                        <div class="flex items-center gap-3">
                            <p class="min-w-0 flex-1"><span class="kicker block text-[11px]">{{ __('Now') }}</span><span class="stat text-d2">{{ Units::weight($plan['kg'], $unit) }}</span></p>
                            <x-icon name="arrow-right" class="size-6 shrink-0 text-accent" :stroke="2.2" />
                            <p class="min-w-0 flex-1 text-right"><span class="kicker block text-[11px]">{{ __('Goal') }}</span><span class="stat text-d2">{{ Units::weight($profile->target_weight_kg, $unit) }}</span></p>
                        </div>
                        <p class="mt-4 border-t border-line pt-4 text-sm">
                            @if ($plan['eta'])
                                {{ __('At this pace you reach it around :date.', ['date' => $plan['eta']->translatedFormat('j F Y')]) }}
                            @elseif (abs($profile->target_weight_kg - $plan['kg']) < 0.5)
                                {{ __('You are at your goal weight. Keep it steady.') }}
                            @else
                                {{ __('Your goal (:goal) does not move your weight toward this target. Change the goal in your profile if the weight matters more.', ['goal' => $profile->goal->label()]) }}
                            @endif
                        </p>
                    </section>
                @endif

                {{-- Burned in training, last 7 days --}}
                <h2 class="section-title"><x-icon name="flame" class="size-4 text-accent" />{{ __('Burned in training') }}</h2>
                <section class="card mb-8 p-5">
                    <p><span class="stat text-d2">{{ Units::number($burnWeek) }}</span> <span class="text-sm text-muted">kcal · {{ __('last 7 days') }}</span></p>
                    <div class="mt-4 flex h-24 items-end gap-2" role="img" aria-label="{{ __('kcal per day') }}">
                        @foreach ($burned as $day)
                            <div class="flex min-w-0 flex-1 flex-col items-center gap-1.5">
                                <span class="num text-[11px] text-muted">{{ $day['kcal'] ?: '' }}</span>
                                <span @class(['w-full max-w-8 rounded-full', 'bg-ember' => $day['kcal'], 'bg-field' => ! $day['kcal']]) style="height: {{ max(6, round($day['kcal'] / $burnMax * 56)) }}px"></span>
                                <span @class(['text-[11px] font-semibold uppercase', 'text-ink' => $day['today'], 'text-muted' => ! $day['today']])>{{ $day['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                    <p class="mt-4 text-[13px] text-muted">{{ __('Your target already counts :days training days a week, so you don\'t need to eat these back.', ['days' => $profile->days_per_week]) }}</p>
                </section>

                {{-- How it is calculated --}}
                <details class="card group mb-8 p-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-semibold">{{ __('How this is calculated') }}<x-icon name="chevron-down" class="size-5 text-muted transition group-open:rotate-180" /></summary>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        @foreach ([
                            [__('Resting burn (BMR, Mifflin-St Jeor)'), Units::number($plan['bmr']).' kcal', Units::weight($plan['kg'], $unit).' · '.Units::number($profile->height_cm).' cm · '.$plan['age'].' '.__('yrs')],
                            [__('Activity factor'), '× '.Units::number($plan['activity'], 3), trans_choice(':count training day a week|:count training days a week', $profile->days_per_week)],
                            [__('Maintenance'), Units::number($plan['tdee']).' kcal', null],
                            [__('Goal adjustment'), ($plan['adjust'] > 0 ? '+' : ($plan['adjust'] < 0 ? '−' : '')).Units::number(abs($plan['adjust'])).' kcal', $profile->goal->label()],
                        ] as [$label, $value, $note])
                            <div class="flex items-baseline justify-between gap-3 border-b border-line pb-2.5">
                                <dt><span class="block">{{ $label }}</span>@if ($note)<span class="block text-[13px] text-muted">{{ $note }}</span>@endif</dt>
                                <dd class="num shrink-0 text-lg">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($plan['floor'])
                        <p class="mt-3 flex gap-2 text-sm"><x-icon name="alert" class="size-4 shrink-0 translate-y-0.5 text-gold" />{{ __('Raised to a safe minimum. Eating less than this is best done with a professional.') }}</p>
                    @endif
                    <p class="mt-3 text-[13px] text-muted">{{ __('Estimates for healthy adults, not medical advice. Check your weight trend after 2–3 weeks and adjust by about 100–200 kcal.') }}</p>
                </details>
            </div>
        </div>
    @endif
@endsection
