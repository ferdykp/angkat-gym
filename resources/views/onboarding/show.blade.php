@extends('layouts.focus', ['title' => __('Let\'s get to know you'), 'padded' => false])

@php
    $year = now()->year;
    $days = [1 => __('Mon'), 2 => __('Tue'), 3 => __('Wed'), 4 => __('Thu'), 5 => __('Fri'), 6 => __('Sat'), 0 => __('Sun')];
    $focus = \App\Http\Requests\ProfileRequest::focusOptions();
    $enter = 'x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-1"';
    // Auto-advance after a single choice; the short delay lets the selection register visually.
    $advance = 'setTimeout(() => next(), 160)';
@endphp

@section('content')
<div x-data="onboarding" class="flex min-h-dvh flex-col">
    {{-- Building the plan --}}
    <div x-show="phase === 'loading'" x-cloak class="flex flex-1 flex-col justify-center px-6" role="status">
        <x-logo :wordmark="false" size="size-20" class="logo-load mb-10" />
        <p class="display text-mega tabular-nums" x-text="Math.round(percent) + '%'"></p>
        <div class="mt-6 h-2 overflow-hidden rounded-full bg-field"><div class="h-full rounded-full bg-ember transition-[width] duration-100" :style="`width: ${percent}%`"></div></div>
        <h1 class="display mt-8 text-[36px]">{{ __('Building your program') }}</h1>
        <p class="mt-1 text-muted" x-text="percent < 30 ? @js(__('Analysing your profile…')) : percent < 60 ? @js(__('Choosing the best exercises…')) : percent < 85 ? @js(__('Calculating starting weights…')) : @js(__('Arranging your weekly schedule…'))"></p>
    </div>

    <div x-show="phase === 'form'" class="flex flex-1 flex-col">
        <header class="sticky top-0 z-20 bg-surface px-2 pt-[max(0.5rem,env(safe-area-inset-top))]">
            <div class="flex h-12 items-center gap-2">
                <button type="button" class="icon-btn" @click="back()" :class="i === 0 && 'invisible'" aria-label="{{ __('Go back') }}"><x-icon name="chevron-left" /></button>
                <div class="flex flex-1 gap-1" role="progressbar" :aria-valuenow="i + 1" aria-valuemin="1" :aria-valuemax="steps.length" :aria-valuetext="(i + 1) + ' / ' + steps.length">
                    <template x-for="(s, n) in steps" :key="s">
                        <span class="h-1.5 flex-1 rounded-full transition-colors duration-300" :class="n <= i ? 'bg-accent' : 'bg-field'"></span>
                    </template>
                </div>
                <span class="num w-11 text-center text-[15px] text-muted" x-text="(i + 1) + '/' + steps.length"></span>
            </div>
        </header>

        <div class="flex-1 px-5 pt-6 pb-32">
            {{-- 1 Goal --}}
            <section {!! $enter !!} x-show="step === 'goal'">
                <h1 class="display text-d2">{{ __('What\'s your main goal?') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('Sets your sets, reps and rest times.') }}</p>
                <div class="space-y-2">
                    @foreach (['build_muscle' => ['dumbbell', __('Hypertrophy: 4 × 10, moderate rest')], 'lose_fat' => ['flame', __('High reps, short rest')], 'get_stronger' => ['trophy', __('Heavy: 5 × 5, long rest')], 'stay_fit' => ['heart', __('Balanced and sustainable')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\Goal::from($value)->label(), 'hint' => $hint, 'active' => "a.goal === '$value'", 'click' => "a.goal = '$value'; $advance"])
                    @endforeach
                </div>
            </section>

            {{-- 2 Experience --}}
            <section {!! $enter !!} x-show="step === 'experience'" x-cloak>
                <h1 class="display text-d2">{{ __('How experienced are you?') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('We\'ll tune volume and exercise choice.') }}</p>
                <div class="space-y-2">
                    @foreach (['beginner' => ['sprout', __('Less than 6 months of regular training')], 'intermediate' => ['bolt', __('6 months – 2 years')], 'advanced' => ['crown', __('More than 2 years, solid technique')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\Experience::from($value)->label(), 'hint' => $hint, 'active' => "a.experience === '$value'", 'click' => "a.experience = '$value'; a.beginner = ".($value === 'beginner' ? 'true' : 'false')."; $advance"])
                    @endforeach
                </div>
            </section>

            {{-- 3 About: gender + birth year --}}
            <section {!! $enter !!} x-show="step === 'about'" x-cloak>
                <h1 class="display text-d2">{{ __('About you') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('Used to estimate starting strength and recovery.') }}</p>
                <p class="section-title">{{ __('Gender') }}</p>
                <div class="segmented mb-8" role="radiogroup" aria-label="{{ __('Gender') }}">
                    @foreach (['male' => ['mars', __('Male')], 'female' => ['venus', __('Female')], 'other' => ['smile', __('Other')]] as $value => [$icon, $label])
                        <button type="button" role="radio" class="seg h-12 gap-1.5 text-[15px]" :class="a.gender === '{{ $value }}' && 'seg-on'" :aria-checked="a.gender === '{{ $value }}'" @click="a.gender = '{{ $value }}'"><x-icon :name="$icon" class="size-[18px]" />{{ $label }}</button>
                    @endforeach
                </div>
                <p class="section-title">{{ __('Birth year') }}</p>
                <div class="card p-4">
                    @include('onboarding._stepper', ['field' => 'birth_year', 'label' => __('Birth year'), 'display' => 'a.birth_year', 'input' => 'setBirthYear(v)', 'unit' => "($year - a.birth_year) + ' ".__('years')."'"])
                </div>
            </section>

            {{-- 4 Body: height + weight + live BMI --}}
            <section {!! $enter !!} x-show="step === 'body'" x-cloak>
                <h1 class="display text-d2">{{ __('Height and weight') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('For your BMI and the starting point of your weight chart.') }}</p>
                <div class="mb-2 flex items-center justify-between px-1"><p class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="ruler" class="size-4" />{{ __('Height') }}</p>@include('onboarding._units', ['field' => 'length_unit', 'options' => ['cm', 'ft']])</div>
                <div class="card mb-6 p-4">
                    <template x-if="a.length_unit === 'cm'">
                        <div>@include('onboarding._stepper', ['field' => 'height_cm', 'label' => __('Height'), 'display' => 'Math.round(a.height_cm)', 'input' => 'setHeight(v)', 'unit' => "'cm'"])</div>
                    </template>
                    <template x-if="a.length_unit === 'ft'">
                        <div>@include('onboarding._stepper', ['field' => 'height_cm', 'label' => __('Height'), 'display' => 'heightDisplay', 'unit' => "'ft / in'"])</div>
                    </template>
                </div>
                <div class="mb-2 flex items-center justify-between px-1"><p class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="scale" class="size-4" />{{ __('Weight') }}</p>@include('onboarding._units', ['field' => 'weight_unit', 'options' => ['kg', 'lbs']])</div>
                <div class="card mb-6 p-4">
                    @include('onboarding._stepper', ['field' => 'weight_kg', 'label' => __('Weight'), 'display' => 'weightIn(a.weight_kg)', 'input' => "setWeight('weight_kg', v)", 'unit' => 'a.weight_unit'])
                </div>
                <div class="card p-4">
                    <div class="flex items-baseline justify-between">
                        <p class="flex items-center gap-1.5 text-[13px] font-medium text-muted"><x-icon name="scale" class="size-4" />BMI</p>
                        <p><span class="stat text-[34px]" x-text="bmi.toFixed(1)"></span> <span class="text-sm font-medium" :style="`color: ${bmiInfo.color}`" x-text="bmiInfo.label"></span></p>
                    </div>
                    <div class="relative mt-4 grid h-2 grid-cols-4 gap-1" aria-hidden="true">
                        <span class="rounded-full bg-muted/40"></span><span class="rounded-full bg-ember"></span><span class="rounded-full bg-gold/60"></span><span class="rounded-full bg-danger/70"></span>
                        <span class="absolute -top-1.5 size-5 -translate-x-1/2 rounded-full border-4 border-card bg-ink transition-[left] duration-300" :style="`left: ${bmiInfo.pos}%`"></span>
                    </div>
                    <p class="mt-3 text-sm text-muted">{{ __('Healthy weight for your height') }}: <span class="font-medium text-ink" x-text="weightIn(healthyRange[0]) + '–' + weightIn(healthyRange[1]) + ' ' + a.weight_unit"></span></p>
                </div>
            </section>

            {{-- 5 Target (BMI-based suggestion, customizable) --}}
            <section {!! $enter !!} x-show="step === 'target'" x-cloak>
                <h1 class="display text-d2">{{ __('Target weight') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('Suggested from your BMI. Change it if you have your own target.') }}</p>
                <div class="card mb-3 p-4">
                    @include('onboarding._stepper', ['field' => 'target', 'label' => __('Target weight'), 'display' => 'weightIn(a.target_weight_kg ?? a.weight_kg)', 'input' => 'setTargetDisplay(v)', 'unit' => 'a.weight_unit'])
                    <p class="num mt-4 text-center text-lg" :class="a.target_weight_kg < a.weight_kg ? 'text-accent' : 'text-muted'"
                       x-text="(Math.abs(a.target_weight_kg - a.weight_kg) < 0.25 ? @js(__('Maintain')) : (a.target_weight_kg < a.weight_kg ? '−' : '+') + weightIn(Math.abs(a.target_weight_kg - a.weight_kg)) + ' ' + a.weight_unit) + ' · BMI ' + targetBmi.toFixed(1)"></p>
                </div>
                <div class="card-night px-5 py-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="flex items-center gap-1.5 text-sm"><x-icon name="sparkle" class="size-4 text-ember" :duo="true" /><span class="text-white/60">{{ __('Suggested') }}</span> <span class="num text-xl text-ember" x-text="weightIn(suggestedTarget) + ' ' + a.weight_unit"></span></p>
                        <span x-show="a.target_auto" class="kicker text-[11px] text-ember">{{ __('In use') }}</span>
                        <button type="button" x-show="!a.target_auto" class="btn-ember btn-sm -my-1" @click="useSuggestion()">{{ __('Use suggestion') }}</button>
                    </div>
                    <p class="mt-2 text-[13px] text-white/60" x-text="bmi < 18.5 ? @js(__('Gain gradually to BMI 20, just inside the healthy range.'))
                        : bmi > 24.9 ? @js(__('Lose down to the top of the healthy range (BMI 24.9).'))
                        : a.goal === 'lose_fat' ? @js(__('Your BMI is healthy; drop about 5% to burn fat.'))
                        : a.goal === 'build_muscle' ? @js(__('Your BMI is healthy; gain about 3% to make room for muscle.'))
                        : @js(__('Your BMI is healthy; keep your current weight.'))"></p>
                </div>
            </section>

            {{-- 6 Focus --}}
            <section {!! $enter !!} x-show="step === 'focus'" x-cloak>
                <h1 class="display text-d2">{{ __('Areas to focus on') }}</h1>
                <p class="mt-3 mb-6 text-[15px] text-muted">{{ __('Choose Full body for balanced training, or tap muscles on the figure.') }}</p>
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($focus as $value => $label)
                        <button type="button" class="chip" :class="a.focus_areas.includes('{{ $value }}') && 'chip-on'" :aria-pressed="a.focus_areas.includes('{{ $value }}')" @click="toggleFocus('{{ $value }}')">{{ $label }}</button>
                    @endforeach
                </div>
                <div x-ref="map" x-effect="a.focus_areas.length; paintMap($refs.map)" @click="clickMap($event)" class="card-night px-8 py-6 map-night">
                    <x-body-map :interactive="true" />
                </div>
            </section>

            {{-- 7 Equipment --}}
            <section {!! $enter !!} x-show="step === 'equipment'" x-cloak>
                <h1 class="display text-d2">{{ __('Available equipment') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('Your plan only uses exercises you can do.') }}</p>
                <div class="space-y-2">
                    @foreach (['gym' => ['building', __('Barbells, machines, cables, dumbbells')], 'dumbbell' => ['home', __('Dumbbells, kettlebells, bands')], 'bodyweight' => ['body', __('Bodyweight only')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\EquipmentLevel::from($value)->label(), 'hint' => $hint, 'active' => "a.equipment_level === '$value'", 'click' => "a.equipment_level = '$value'; $advance"])
                    @endforeach
                </div>
            </section>

            {{-- 8 Schedule: days (= frequency) + session length --}}
            <section {!! $enter !!} x-show="step === 'schedule'" x-cloak>
                <h1 class="display text-d2">{{ __('Training schedule') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('The number of days sets your training split.') }}</p>
                <p class="section-title flex items-center gap-1.5"><x-icon name="calendar" class="size-4" />{{ __('Training days') }}</p>
                <div class="grid grid-cols-7 gap-1.5">
                    @foreach ($days as $value => $label)
                        <button type="button" class="h-16 rounded-full font-display text-[15px] font-bold uppercase transition-colors disabled:opacity-40" :class="a.training_days.includes({{ $value }}) ? 'bg-ember text-on-ember' : 'bg-card'"
                                :aria-pressed="a.training_days.includes({{ $value }})" :disabled="maxDaysReached && !a.training_days.includes({{ $value }})" @click="toggleDay({{ $value }})">{{ $label }}</button>
                    @endforeach
                </div>
                <p class="mt-3 mb-8 px-1 text-sm text-muted">
                    <span class="num text-lg text-ink" x-text="a.training_days.length"></span> {{ __('days per week') }}
                    <span x-show="maxDaysReached">· {{ __('max 6, keep one rest day') }}</span>
                </p>
                <p class="section-title flex items-center gap-1.5"><x-icon name="clock" class="size-4" />{{ __('Session length') }}</p>
                <div class="grid grid-cols-4 gap-2" role="radiogroup" aria-label="{{ __('Session length') }}">
                    @foreach ([30 => 4, 45 => 5, 60 => 6, 90 => 7] as $value => $n)
                        <button type="button" role="radio" class="flex flex-col items-center rounded-[22px] bg-card py-4 transition-colors" :class="a.session_minutes === {{ $value }} && 'bg-ink text-surface'" :aria-checked="a.session_minutes === {{ $value }}" @click="a.session_minutes = {{ $value }}">
                            <span class="display text-[34px] ">{{ $value }}</span><span class="kicker text-[10px]">{{ __('min') }} · {{ $n }} {{ __('ex') }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- 9 Strength (1RM) --}}
            <section {!! $enter !!} x-show="step === 'strength'" x-cloak>
                <h1 class="display text-d2">{{ __('How strong are you now?') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('Enter your best weight and reps. We estimate your 1RM (Epley) for starting weights.') }}</p>
                <label class="choice mb-5 cursor-pointer" :class="a.beginner && 'choice-on'">
                    <input type="checkbox" class="size-5 shrink-0 accent-[var(--app-ink)]" x-model="a.beginner">
                    <span><span class="block font-medium">{{ __('I\'m a beginner / not sure') }}</span><span class="block text-sm text-muted">{{ __('Starting weights stay empty; fill them in at your first workout.') }}</span></span>
                </label>
                <div class="list-group" x-show="!a.beginner">
                    <div class="grid grid-cols-[1fr_5rem_4rem] gap-2 px-4 py-2 text-xs text-muted">
                        <span>{{ __('Exercises') }}</span><span class="text-center" x-text="@js(__('Load')) + ' (' + a.weight_unit + ')'"></span><span class="text-center">{{ __('Reps') }}</span>
                    </div>
                    @foreach (['bench' => __('Bench press'), 'squat' => __('Squat'), 'deadlift' => __('Deadlift')] as $lift => $label)
                        <div class="grid grid-cols-[1fr_5rem_4rem] items-center gap-2 px-4 py-2.5">
                            <div class="min-w-0"><p class="font-medium">{{ $label }}</p><p class="text-xs text-muted tabular-nums">1RM ≈ <span x-text="oneRmDisplay('{{ $lift }}')"></span></p></div>
                            <input type="number" inputmode="decimal" min="0" step="0.5" class="num-input" x-model.number="a.lifts.{{ $lift }}.weight" placeholder="—" aria-label="{{ $label }} {{ __('weight') }}">
                            <input type="number" inputmode="numeric" min="1" max="30" class="num-input" x-model.number="a.lifts.{{ $lift }}.reps" aria-label="{{ $label }} reps">
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- 10 Limitations + motivation --}}
            <section {!! $enter !!} x-show="step === 'limits'" x-cloak>
                <h1 class="display text-d2">{{ __('Anything we should know') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('We avoid exercises that load problem areas.') }}</p>
                <p class="section-title flex items-center gap-1.5"><x-icon name="shield" class="size-4" />{{ __('Pain or injuries') }}</p>
                <div class="mb-8 flex flex-wrap gap-2">
                    <button type="button" class="chip" :class="a.limitations.length === 0 && 'chip-on'" :aria-pressed="a.limitations.length === 0" @click="a.limitations = []">{{ __('None') }}</button>
                    @foreach (['knee' => __('Knee'), 'lower_back' => __('Lower back'), 'shoulder' => __('Shoulders')] as $value => $label)
                        <button type="button" class="chip" :class="a.limitations.includes('{{ $value }}') && 'chip-on'" :aria-pressed="a.limitations.includes('{{ $value }}')" @click="toggle('limitations', '{{ $value }}')">{{ $label }}</button>
                    @endforeach
                </div>
                <p class="section-title flex items-center gap-1.5"><x-icon name="heart" class="size-4" />{{ __('Motivation (optional)') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (['look_better' => __('Look better'), 'health' => __('Health'), 'strength' => __('Get stronger'), 'confidence' => __('Confidence'), 'energy' => __('More energy'), 'sport' => __('Sport performance')] as $value => $label)
                        <button type="button" class="chip" :class="a.motivations.includes('{{ $value }}') && 'chip-on'" :aria-pressed="a.motivations.includes('{{ $value }}')" @click="toggle('motivations', '{{ $value }}')">{{ $label }}</button>
                    @endforeach
                </div>
            </section>

            {{-- 11 Summary --}}
            <section {!! $enter !!} x-show="step === 'summary'" x-cloak>
                <h1 class="display text-d2">{{ __('One last check') }}</h1>
                <p class="mt-3 mb-7 text-[15px] text-muted">{{ __('Tap a row to change it.') }}</p>
                @php
                    $rows = [
                        'goal' => [__('Goal'), "{build_muscle: '".\App\Enums\Goal::BuildMuscle->label()."', lose_fat: '".\App\Enums\Goal::LoseFat->label()."', get_stronger: '".\App\Enums\Goal::GetStronger->label()."', stay_fit: '".\App\Enums\Goal::StayFit->label()."'}[a.goal]"],
                        'experience' => [__('Experience'), "{beginner: '".\App\Enums\Experience::Beginner->label()."', intermediate: '".\App\Enums\Experience::Intermediate->label()."', advanced: '".\App\Enums\Experience::Advanced->label()."'}[a.experience]"],
                        'body' => [__('Height / weight'), "heightDisplay + (a.length_unit === 'cm' ? ' cm' : '') + ' · ' + weightIn(a.weight_kg) + ' ' + a.weight_unit"],
                        'target' => [__('Target weight'), "weightIn(a.target_weight_kg ?? a.weight_kg) + ' ' + a.weight_unit"],
                        'focus' => [__('Focus'), "a.focus_areas.length ? a.focus_areas.map(f => (".json_encode($focus).")[f]).join(', ') : '".__('Balanced')."'"],
                        'equipment' => [__('Equipment'), "{gym: '".\App\Enums\EquipmentLevel::Gym->label()."', dumbbell: '".\App\Enums\EquipmentLevel::Dumbbell->label()."', bodyweight: '".\App\Enums\EquipmentLevel::Bodyweight->label()."'}[a.equipment_level]"],
                        'schedule' => [__('Schedule'), "a.training_days.length + ' ".__('days')." × ' + a.session_minutes + ' ".__('min')."'"],
                        'strength' => [__('1RM'), "a.beginner ? '".__('Beginner')."' : ['bench','squat','deadlift'].map(l => oneRmDisplay(l)).join(' · ')"],
                    ];
                @endphp
                <dl class="list-group">
                    @foreach ($rows as $stepKey => [$label, $expr])
                        <button type="button" class="list-row justify-between gap-4" @click="goTo('{{ $stepKey }}')">
                            <dt class="text-muted">{{ $label }}</dt>
                            <dd class="flex min-w-0 items-center gap-1 font-medium"><span class="block  break-words" x-text="{{ $expr }}"></span><x-icon name="chevron-right" class="size-4 shrink-0 text-muted" /></dd>
                        </button>
                    @endforeach
                </dl>
            </section>
        </div>

        <footer class="focus-col fixed inset-x-0 bottom-0 z-20 bg-gradient-to-t from-surface via-surface to-transparent px-5 pt-8 pb-[max(1rem,env(safe-area-inset-bottom))]">
            <button type="button" class="btn-ember w-full" :disabled="!valid" @click="next()">
                <span x-text="i === steps.length - 1 ? @js(__('Create my plan')) : @js(__('Next'))"></span><x-icon name="arrow-right" class="size-5" :stroke="2.4" />
            </button>
        </footer>
    </div>
</div>
@endsection
