@extends('layouts.focus', ['title' => __('Kenalan dulu'), 'padded' => false])

@php
    $year = now()->year;
    $days = [1 => __('Sen'), 2 => __('Sel'), 3 => __('Rab'), 4 => __('Kam'), 5 => __('Jum'), 6 => __('Sab'), 0 => __('Min')];
    $focus = \App\Http\Requests\ProfileRequest::focusOptions();
@endphp

@section('content')
<div x-data="onboarding" class="flex min-h-dvh flex-col">
    {{-- Loading --}}
    <div x-show="phase === 'loading'" x-cloak class="flex flex-1 flex-col items-center justify-center px-8 text-center">
        <div class="relative size-44">
            <svg viewBox="0 0 100 100" class="size-full -rotate-90">
                <circle cx="50" cy="50" r="44" fill="none" stroke="var(--app-line)" stroke-width="6" />
                <circle cx="50" cy="50" r="44" fill="none" stroke="var(--color-primary)" stroke-width="6" stroke-linecap="round"
                        stroke-dasharray="276.46" :stroke-dashoffset="276.46 * (1 - percent / 100)" class="transition-[stroke-dashoffset] duration-100" />
            </svg>
            <span class="absolute inset-0 flex items-center justify-center text-4xl font-bold tabular-nums" x-text="Math.round(percent) + '%'"></span>
        </div>
        <h1 class="mt-8 text-2xl font-bold">{{ __('Menyusun plan untukmu') }}</h1>
        <p class="mt-2 text-muted" x-text="percent < 30 ? @js(__('Menganalisis profilmu…')) : percent < 60 ? @js(__('Memilih gerakan terbaik…')) : percent < 85 ? @js(__('Menghitung beban awal…')) : @js(__('Menyusun jadwal mingguan…'))"></p>
    </div>

    <div x-show="phase === 'form'" class="flex flex-1 flex-col">
        <header class="sticky top-0 z-20 bg-surface/90 px-4 pt-4 pb-3 backdrop-blur">
            <div class="flex items-center gap-3">
                <button type="button" class="icon-btn -ml-2" @click="back()" :class="i === 0 && 'invisible'" aria-label="{{ __('Kembali') }}"><x-icon name="chevron-left" /></button>
                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-field" role="progressbar" :aria-valuenow="i + 1" aria-valuemin="1" :aria-valuemax="steps.length">
                    <div class="grad h-full rounded-full transition-all duration-500 ease-[cubic-bezier(0.22,1,0.36,1)]" :style="`width: ${progress}%`"></div>
                </div>
                <span class="w-10 text-right text-sm font-semibold text-muted tabular-nums" x-text="(i + 1) + '/' + steps.length"></span>
            </div>
        </header>

        <div class="flex-1 px-5 pt-4 pb-32">
            {{-- 1 Gender --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'gender'">
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Apa jenis kelaminmu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Dipakai untuk memperkirakan kekuatan awal dan kebutuhan latihan.') }}</p>
                <div class="space-y-3">
                    @foreach (['male' => ['mars', __('Pria')], 'female' => ['venus', __('Wanita')], 'other' => ['smile', __('Lainnya / tidak ingin menyebut')]] as $value => [$icon, $label])
                        @include('onboarding._option', ['icon' => $icon, 'label' => $label, 'active' => "a.gender === '$value'", 'click' => "a.gender = '$value'; setTimeout(() => next(), 180)"])
                    @endforeach
                </div>
            </section>

            {{-- 2 Goal --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'goal'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Apa tujuan utamamu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Menentukan set, repetisi, dan waktu istirahat.') }}</p>
                <div class="space-y-3">
                    @foreach (['build_muscle' => ['dumbbell', __('Hipertrofi: 4 × 10, istirahat sedang')], 'lose_fat' => ['flame', __('Repetisi tinggi, istirahat singkat')], 'get_stronger' => ['trophy', __('Beban berat: 5 × 5, istirahat panjang')], 'stay_fit' => ['heart', __('Seimbang dan berkelanjutan')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\Goal::from($value)->label(), 'hint' => $hint, 'active' => "a.goal === '$value'", 'click' => "a.goal = '$value'; setTimeout(() => next(), 180)"])
                    @endforeach
                </div>
            </section>

            {{-- 3 Experience --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'experience'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Seberapa berpengalaman kamu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Kami sesuaikan volume dan pilihan gerakan.') }}</p>
                <div class="space-y-3">
                    @foreach (['beginner' => ['sprout', __('Kurang dari 6 bulan latihan rutin')], 'intermediate' => ['bolt', __('6 bulan – 2 tahun')], 'advanced' => ['crown', __('Lebih dari 2 tahun, paham teknik')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\Experience::from($value)->label(), 'hint' => $hint, 'active' => "a.experience === '$value'", 'click' => "a.experience = '$value'; setTimeout(() => next(), 180)"])
                    @endforeach
                </div>
            </section>

            {{-- 4 Age --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'age'" x-cloak class="text-center">
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Tahun berapa kamu lahir?') }}</h1>
                <p class="mt-2 mb-10 text-muted">{{ __('Usia memengaruhi pemulihan dan intensitas.') }}</p>
                <p class="text-6xl font-bold tabular-nums" x-text="a.birth_year"></p>
                <p class="mb-6 text-muted"><span x-text="{{ $year }} - a.birth_year"></span> {{ __('tahun') }}</p>
                @include('onboarding._ruler', ['min' => 1940, 'max' => $year - 12, 'step' => 1, 'value' => 'a.birth_year', 'change' => 'a.birth_year = v'])
            </section>

            {{-- 5 Height --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'height'" x-cloak class="text-center">
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Berapa tinggi badanmu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Untuk menghitung BMI.') }}</p>
                @include('onboarding._unit-toggle', ['field' => 'length_unit', 'options' => ['cm', 'ft']])
                <p class="text-6xl font-bold tabular-nums"><span x-text="heightDisplay"></span> <span class="text-2xl text-muted" x-show="a.length_unit === 'cm'">cm</span></p>
                <div class="mt-6">
                    <template x-if="a.length_unit === 'cm'">
                        <div>@include('onboarding._ruler', ['min' => 120, 'max' => 220, 'step' => 1, 'value' => 'a.height_cm', 'change' => 'a.height_cm = v'])</div>
                    </template>
                    <template x-if="a.length_unit === 'ft'">
                        <div>@include('onboarding._ruler', ['min' => 48, 'max' => 86, 'step' => 1, 'value' => 'Math.round(a.height_cm / 2.54)', 'change' => 'a.height_cm = Math.round(v * 2.54 * 10) / 10'])</div>
                    </template>
                </div>
            </section>

            {{-- 6 Weight --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'weight'" x-cloak class="text-center">
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Berapa berat badanmu sekarang?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Disimpan sebagai titik awal grafik progresmu.') }}</p>
                @include('onboarding._unit-toggle', ['field' => 'weight_unit', 'options' => ['kg', 'lbs']])
                <p class="text-6xl font-bold tabular-nums"><span x-text="weightIn(a.weight_kg)"></span> <span class="text-2xl text-muted" x-text="a.weight_unit"></span></p>
                <div class="mt-6">
                    <template x-if="a.weight_unit === 'kg'">
                        <div>@include('onboarding._ruler', ['min' => 35, 'max' => 200, 'step' => 0.5, 'value' => 'a.weight_kg', 'change' => 'a.weight_kg = v'])</div>
                    </template>
                    <template x-if="a.weight_unit === 'lbs'">
                        <div>@include('onboarding._ruler', ['min' => 77, 'max' => 440, 'step' => 1, 'value' => 'Math.round(a.weight_kg * 2.20462)', 'change' => "setWeight('weight_kg', v)"])</div>
                    </template>
                </div>
            </section>

            {{-- 7 BMI --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'bmi'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Indeks massa tubuhmu') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('BMI hanya gambaran kasar; massa otot ikut terhitung.') }}</p>
                <div class="card p-6 text-center">
                    <p class="text-sm font-semibold text-muted">BMI</p>
                    <p class="text-6xl font-bold tabular-nums" :style="`color: ${bmiInfo.color}`" x-text="bmi.toFixed(1)"></p>
                    <p class="mt-1 font-semibold" :style="`color: ${bmiInfo.color}`" x-text="bmiInfo.label"></p>
                    <div class="relative mt-6 h-3 rounded-full" style="background: linear-gradient(90deg, #3B82F6 0 25%, #3E8E41 25% 50%, #E8912D 50% 75%, #D93B3B 75%)">
                        <span class="absolute -top-1.5 size-6 -translate-x-1/2 rounded-full border-4 border-card shadow transition-all duration-500" :style="`left: ${bmiInfo.pos}%; background: ${bmiInfo.color}`"></span>
                    </div>
                    <div class="mt-2 grid grid-cols-4 text-[11px] text-muted"><span>&lt;18,5</span><span>18,5–25</span><span>25–30</span><span>30+</span></div>
                    <p class="mt-6 text-sm text-muted">{{ __('Tinggi') }} <b class="text-ink" x-text="heightDisplay + (a.length_unit === 'cm' ? ' cm' : '')"></b> · {{ __('Berat') }} <b class="text-ink" x-text="weightIn(a.weight_kg) + ' ' + a.weight_unit"></b></p>
                    <p class="mt-1 text-sm text-muted">{{ __('Berat sehat untuk tinggimu') }}: <b class="text-done" x-text="weightIn(healthyRange[0]) + '–' + weightIn(healthyRange[1]) + ' ' + a.weight_unit"></b></p>
                </div>
            </section>

            {{-- 8 Target (BMI-based suggestion, customizable) --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'target'" x-cloak class="text-center">
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Berapa target berat badanmu?') }}</h1>
                <p class="mt-2 mb-4 text-muted">{{ __('Kami sarankan dari BMI-mu. Geser penggaris untuk menentukan sendiri.') }}</p>

                <div class="mb-5 rounded-2xl p-4 text-left transition" :class="a.target_auto ? 'bg-primary-soft' : 'bg-card'">
                    <div class="flex items-start gap-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary text-white"><x-icon name="sparkle" class="size-5" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-muted">
                                BMI <b class="text-ink" x-text="bmi.toFixed(1)"></b> · <span :style="`color: ${bmiInfo.color}`" class="font-semibold" x-text="bmiInfo.label"></span>
                            </p>
                            <p class="mt-0.5 font-bold">{{ __('Saran') }}: <span class="text-primary" x-text="weightIn(suggestedTarget) + ' ' + a.weight_unit"></span></p>
                            <p class="mt-1 text-xs text-muted" x-text="bmi < 18.5 ? @js(__('Naik bertahap ke BMI 20, sedikit di atas batas bawah rentang sehat.'))
                                : bmi > 24.9 ? @js(__('Turun ke batas atas rentang sehat (BMI 24,9).'))
                                : a.goal === 'lose_fat' ? @js(__('BMI-mu sudah sehat; turun ±5% untuk membakar lemak.'))
                                : a.goal === 'build_muscle' ? @js(__('BMI-mu sudah sehat; naik ±3% untuk ruang membangun otot.'))
                                : @js(__('BMI-mu sudah sehat; pertahankan berat sekarang.'))"></p>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end" x-show="!a.target_auto">
                        <button type="button" class="btn-soft px-3 py-1.5 text-xs" @click="useSuggestion()">{{ __('Pakai saran') }}</button>
                    </div>
                </div>

                @include('onboarding._unit-toggle', ['field' => 'weight_unit', 'options' => ['kg', 'lbs']])
                <p class="text-6xl font-bold tabular-nums"><span x-text="weightIn(a.target_weight_kg ?? a.weight_kg)"></span> <span class="text-2xl text-muted" x-text="a.weight_unit"></span></p>
                <p class="mt-2 text-sm font-semibold" :class="a.target_weight_kg < a.weight_kg ? 'text-done' : 'text-primary'"
                   x-text="(Math.abs(a.target_weight_kg - a.weight_kg) < 0.25 ? @js(__('Pertahankan')) : (a.target_weight_kg < a.weight_kg ? '−' : '+') + weightIn(Math.abs(a.target_weight_kg - a.weight_kg)) + ' ' + a.weight_unit) + ' · BMI ' + targetBmi.toFixed(1)"></p>
                <p class="mt-1 text-xs font-semibold" :class="a.target_auto ? 'text-primary' : 'text-muted'" x-text="a.target_auto ? @js(__('Mengikuti saran')) : @js(__('Target custom'))"></p>
                <div class="mt-5">
                    <template x-if="a.weight_unit === 'kg'">
                        <div>@include('onboarding._ruler', ['min' => 35, 'max' => 200, 'step' => 0.5, 'value' => '(a.target_weight_kg ?? a.weight_kg)', 'change' => 'setTarget(v)'])</div>
                    </template>
                    <template x-if="a.weight_unit === 'lbs'">
                        <div>@include('onboarding._ruler', ['min' => 77, 'max' => 440, 'step' => 1, 'value' => 'Math.round((a.target_weight_kg ?? a.weight_kg) * 2.20462)', 'change' => 'setTarget(Math.round(v / 2.20462 * 10) / 10)'])</div>
                    </template>
                </div>
            </section>

            {{-- 9 Focus --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'focus'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Area mana yang ingin difokuskan?') }}</h1>
                <p class="mt-2 mb-4 text-muted">{{ __('Pilih Seluruh tubuh untuk latihan seimbang, atau ketuk otot di gambar untuk area tertentu.') }}</p>
                <div class="mb-4 flex flex-wrap justify-center gap-2">
                    @foreach ($focus as $value => $label)
                        <button type="button" class="chip" :class="a.focus_areas.includes('{{ $value }}') && 'chip-active'" @click="toggleFocus('{{ $value }}')">
                            @if ($value === 'full')<x-icon name="body" class="size-4" />@endif {{ $label }}
                        </button>
                    @endforeach
                </div>
                <div x-ref="map" x-effect="a.focus_areas.length; paintMap($refs.map)" @click="clickMap($event)" class="card mx-auto max-w-[300px] px-6 py-4">
                    <x-body-map :interactive="true" />
                </div>
            </section>

            {{-- 10 Equipment --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'equipment'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Peralatan apa yang tersedia?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Plan hanya memakai gerakan yang bisa kamu lakukan.') }}</p>
                <div class="space-y-3">
                    @foreach (['gym' => ['building', __('Barbel, mesin, kabel, dumbbell')], 'dumbbell' => ['home', __('Dumbbell, kettlebell, band')], 'bodyweight' => ['body', __('Hanya berat badan')]] as $value => [$icon, $hint])
                        @include('onboarding._option', ['icon' => $icon, 'label' => \App\Enums\EquipmentLevel::from($value)->label(), 'hint' => $hint, 'active' => "a.equipment_level === '$value'", 'click' => "a.equipment_level = '$value'; setTimeout(() => next(), 180)"])
                    @endforeach
                </div>
            </section>

            {{-- 11 Frequency --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'frequency'" x-cloak class="text-center">
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Berapa hari per minggu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Menentukan pembagian latihan (split).') }}</p>
                <div class="relative mx-auto w-64">
                    <svg viewBox="0 0 120 70" class="w-full">
                        <path d="M10 62 A50 50 0 0 1 110 62" fill="none" stroke="var(--app-line)" stroke-width="10" stroke-linecap="round" />
                        <path d="M10 62 A50 50 0 0 1 110 62" fill="none" stroke="var(--color-primary)" stroke-width="10" stroke-linecap="round"
                              pathLength="100" stroke-dasharray="100" :stroke-dashoffset="100 - (a.days_per_week / 6) * 100" class="transition-[stroke-dashoffset] duration-300" />
                    </svg>
                    <div class="absolute inset-x-0 bottom-0 text-center">
                        <p class="text-5xl font-bold" x-text="a.days_per_week"></p>
                        <p class="text-sm font-semibold text-primary" x-text="frequencyLabel"></p>
                    </div>
                </div>
                <input type="range" min="1" max="6" step="1" x-model.number="a.days_per_week" class="mt-8 w-full accent-primary" aria-label="{{ __('Hari per minggu') }}">
                <div class="flex justify-between px-1 text-xs text-muted">@for ($d = 1; $d <= 6; $d++)<span>{{ $d }}</span>@endfor</div>
            </section>

            {{-- 12 Days --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'days'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Hari apa saja kamu latihan?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Pilih') }} <b x-text="a.days_per_week"></b> {{ __('hari. Beri jeda untuk pemulihan.') }}</p>
                <div class="grid grid-cols-7 gap-1.5">
                    @foreach ($days as $value => $label)
                        <button type="button" class="aspect-square rounded-2xl text-sm font-bold transition" :class="a.training_days.includes({{ $value }}) ? 'bg-primary text-white' : 'bg-card'" @click="toggleDay({{ $value }})">{{ $label }}</button>
                    @endforeach
                </div>
                <p class="mt-4 text-center text-sm" :class="valid ? 'text-done' : 'text-muted'">
                    <span x-text="a.training_days.length"></span>/<span x-text="a.days_per_week"></span> {{ __('hari dipilih') }}
                </p>
            </section>

            {{-- 13 Duration --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'duration'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Berapa lama tiap sesi?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Menentukan jumlah gerakan per hari.') }}</p>
                <div class="grid grid-cols-2 gap-3">
                    @foreach ([30 => __('4 gerakan'), 45 => __('5 gerakan'), 60 => __('6 gerakan'), 90 => __('7 gerakan')] as $value => $hint)
                        <button type="button" class="option-card flex-col items-start gap-1 p-5" :class="a.session_minutes === {{ $value }} && 'option-card-active'" @click="a.session_minutes = {{ $value }}; setTimeout(() => next(), 180)">
                            <span class="text-3xl font-bold">{{ $value }}</span><span class="text-sm text-muted">{{ __('menit') }} · {{ $hint }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- 14 1RM --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'onerm'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Seberapa kuat kamu sekarang?') }}</h1>
                <p class="mt-2 mb-5 text-muted">{{ __('Isi beban & repetisi terbaikmu. Kami hitung estimasi 1RM (Epley) untuk beban awal.') }}</p>
                <label class="option-card mb-4" :class="a.beginner && 'option-card-active'">
                    <input type="checkbox" class="size-5 accent-primary" x-model="a.beginner">
                    <span><span class="block font-semibold">{{ __('Saya pemula / belum tahu') }}</span><span class="block text-sm text-muted">{{ __('Beban awal dikosongkan, isi saat latihan pertama.') }}</span></span>
                </label>
                <div class="space-y-3" x-show="!a.beginner" x-transition.opacity>
                    @foreach (['bench' => __('Bench press'), 'squat' => __('Squat'), 'deadlift' => __('Deadlift')] as $lift => $label)
                        <div class="card p-4">
                            <div class="mb-3 flex items-center justify-between"><p class="font-semibold">{{ $label }}</p><p class="text-sm text-muted">1RM ≈ <b class="text-primary" x-text="oneRmDisplay('{{ $lift }}')"></b></p></div>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="text-xs font-medium text-muted"><span x-text="@js(__('Beban')) + ' (' + a.weight_unit + ')'"></span>
                                    <input type="number" inputmode="decimal" min="0" step="0.5" class="num-input mt-1" x-model.number="a.lifts.{{ $lift }}.weight" placeholder="—"></label>
                                <label class="text-xs font-medium text-muted">{{ __('Repetisi') }}
                                    <input type="number" inputmode="numeric" min="1" max="30" class="num-input mt-1" x-model.number="a.lifts.{{ $lift }}.reps"></label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- 15 Limitations --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'limitations'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Ada keluhan atau cedera?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Gerakan yang membebani area ini kami hindari.') }}</p>
                <div class="space-y-3">
                    @foreach (['knee' => ['alert', __('Lutut')], 'lower_back' => ['alert', __('Punggung bawah')], 'shoulder' => ['alert', __('Bahu')]] as $value => [$icon, $label])
                        @include('onboarding._option', ['icon' => $icon, 'label' => $label, 'active' => "a.limitations.includes('$value')", 'click' => "toggle('limitations', '$value')"])
                    @endforeach
                    @include('onboarding._option', ['icon' => 'check', 'label' => __('Tidak ada'), 'active' => 'a.limitations.length === 0', 'click' => 'a.limitations = []'])
                </div>
            </section>

            {{-- 16 Motivation --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'motivation'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Apa yang memotivasimu?') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Pilih sebanyak yang kamu mau.') }}</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (['look_better' => __('Tampil lebih baik'), 'health' => __('Kesehatan'), 'strength' => __('Lebih kuat'), 'confidence' => __('Percaya diri'), 'energy' => __('Lebih berenergi'), 'sport' => __('Performa olahraga')] as $value => $label)
                        <button type="button" class="chip px-4 py-3 text-base" :class="a.motivations.includes('{{ $value }}') && 'chip-active'" @click="toggle('motivations', '{{ $value }}')">{{ $label }}</button>
                    @endforeach
                </div>
            </section>

            {{-- 17 Summary --}}
            <section x-transition:enter="transition duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)]" x-transition:enter-start="opacity-0 translate-x-6" x-show="step === 'summary'" x-cloak>
                <h1 class="text-[28px] leading-tight font-bold">{{ __('Cek sekali lagi') }}</h1>
                <p class="mt-2 mb-6 text-muted">{{ __('Ketuk baris untuk mengubah.') }}</p>
                <dl class="card divide-y divide-line">
                    @php
                        $rows = [
                            'goal' => [__('Tujuan'), "{build_muscle: '".\App\Enums\Goal::BuildMuscle->label()."', lose_fat: '".\App\Enums\Goal::LoseFat->label()."', get_stronger: '".\App\Enums\Goal::GetStronger->label()."', stay_fit: '".\App\Enums\Goal::StayFit->label()."'}[a.goal]"],
                            'experience' => [__('Pengalaman'), "{beginner: '".\App\Enums\Experience::Beginner->label()."', intermediate: '".\App\Enums\Experience::Intermediate->label()."', advanced: '".\App\Enums\Experience::Advanced->label()."'}[a.experience]"],
                            'height' => [__('Tinggi / berat'), "heightDisplay + (a.length_unit === 'cm' ? ' cm' : '') + ' · ' + weightIn(a.weight_kg) + ' ' + a.weight_unit"],
                            'target' => [__('Target berat'), "weightIn(a.target_weight_kg ?? a.weight_kg) + ' ' + a.weight_unit"],
                            'focus' => [__('Fokus'), "a.focus_areas.length ? a.focus_areas.map(f => (".json_encode($focus).")[f]).join(', ') : '".__('Seimbang')."'"],
                            'equipment' => [__('Peralatan'), "{gym: '".\App\Enums\EquipmentLevel::Gym->label()."', dumbbell: '".\App\Enums\EquipmentLevel::Dumbbell->label()."', bodyweight: '".\App\Enums\EquipmentLevel::Bodyweight->label()."'}[a.equipment_level]"],
                            'frequency' => [__('Jadwal'), "a.days_per_week + ' ".__('hari')." × ' + a.session_minutes + ' ".__('mnt')."'"],
                            'onerm' => [__('1RM'), "a.beginner ? '".__('Pemula')."' : ['bench','squat','deadlift'].map(l => oneRmDisplay(l)).join(' · ')"],
                        ];
                    @endphp
                    @foreach ($rows as $stepKey => [$label, $expr])
                        <button type="button" class="flex w-full items-center justify-between gap-4 px-4 py-3.5 text-left" @click="goTo('{{ $stepKey }}')">
                            <dt class="text-muted">{{ $label }}</dt>
                            <dd class="truncate text-right font-semibold" x-text="{{ $expr }}"></dd>
                        </button>
                    @endforeach
                </dl>
            </section>
        </div>

        <footer class="fixed inset-x-0 bottom-0 z-20 mx-auto max-w-[480px] bg-gradient-to-t from-surface via-surface to-transparent px-5 pt-8 pb-[max(1.25rem,env(safe-area-inset-bottom))]">
            <button type="button" class="btn-primary w-full py-4" :disabled="!valid" @click="next()"
                    x-text="i === steps.length - 1 ? @js(__('BUAT PLAN SAYA')) : @js(__('LANJUT'))"></button>
        </footer>
    </div>
</div>
@endsection
